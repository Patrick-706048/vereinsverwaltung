<?php

namespace App\Services;

use DOMDocument;
use DOMXPath;

/** Liest Eckdaten aus XRechnung (CII und UBL) und aus ZUGFeRD-PDFs mit eingebettetem CII-XML. Ohne externe Bibliothek. */
class ERechnung
{
    private const MAX_BYTES = 8_000_000;

    /** Kernangaben für das Formular. */
    public function auslesen(string $inhalt, string $mime): ?array
    {
        return $this->analysieren($inhalt)['kern'] ?? null;
    }

    /** @return array{kern: array, details: array}|null */
    public function analysieren(string $inhalt): ?array
    {
        if (strlen($inhalt) > self::MAX_BYTES) {
            return null;
        }
        $xml = null;
        if (str_starts_with(ltrim($inhalt), '<')) {
            $xml = $inhalt;
        } elseif (str_starts_with($inhalt, '%PDF')) {
            $xml = $this->xmlAusPdf($inhalt);
        }

        $dom = $xml ? $this->dom($xml) : null;
        $kern = $dom ? $this->parse($xml) : null;

        return $kern ? ['kern' => $kern, 'details' => $this->details($dom)] : null;
    }

    private function dom(string $xml): ?DOMDocument
    {
        $dom = new DOMDocument();
        $vorher = libxml_use_internal_errors(true);
        $ok = $dom->loadXML($xml, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_use_internal_errors($vorher);

        return $ok ? $dom : null;
    }

    /** Positionen, Steuern und Beträge für eine lesbare Ansicht. */
    private function details(DOMDocument $dom): array
    {
        $x = new DOMXPath($dom);
        $root = $dom->documentElement->localName;
        $ln = fn (string $n) => "*[local-name()='$n']";
        $text = fn (string $pfad, $kontext = null) => trim((string) ($x->query($pfad, $kontext)->item(0)?->textContent ?? ''));
        $cent = fn (string $v) => preg_match('/^-?\d+(\.\d+)?$/', $v) ? (int) round(((float) $v) * 100) : null;
        $aus = ['positionen' => [], 'steuern' => []];
        if ($root === 'CrossIndustryInvoice') {
            $aus['kaeufer'] = $text("//{$ln('BuyerTradeParty')}/{$ln('Name')}");
            $aus['netto_cent'] = $cent($text("//{$ln('SpecifiedTradeSettlementHeaderMonetarySummation')}/{$ln('TaxBasisTotalAmount')}"));
            $aus['steuer_cent'] = $cent($text("//{$ln('SpecifiedTradeSettlementHeaderMonetarySummation')}/{$ln('TaxTotalAmount')}"));
            $aus['brutto_cent'] = $cent($text("//{$ln('SpecifiedTradeSettlementHeaderMonetarySummation')}/{$ln('GrandTotalAmount')}"));
            $aus['verwendungszweck'] = $text("//{$ln('PaymentReference')}");
            foreach ($x->query("//{$ln('IncludedSupplyChainTradeLineItem')}") as $z) {
                $aus['positionen'][] = ['name' => $text(".//{$ln('SpecifiedTradeProduct')}/{$ln('Name')}", $z), 'menge' => $text(".//{$ln('BilledQuantity')}", $z),
                    'einzel_cent' => $cent($text(".//{$ln('NetPriceProductTradePrice')}/{$ln('ChargeAmount')}", $z)), 'summe_cent' => $cent($text(".//{$ln('LineTotalAmount')}", $z))];
            }
            foreach ($x->query("//{$ln('ApplicableHeaderTradeSettlement')}/{$ln('ApplicableTradeTax')}") as $t) {
                $aus['steuern'][] = ['satz' => $text(".//{$ln('RateApplicablePercent')}", $t), 'betrag_cent' => $cent($text(".//{$ln('CalculatedAmount')}", $t))];
            }
        } else {
            $aus['kaeufer'] = $text("//{$ln('AccountingCustomerParty')}//{$ln('RegistrationName')}") ?: $text("//{$ln('AccountingCustomerParty')}//{$ln('PartyName')}/{$ln('Name')}");
            $aus['netto_cent'] = $cent($text("//{$ln('LegalMonetaryTotal')}/{$ln('TaxExclusiveAmount')}"));
            $aus['brutto_cent'] = $cent($text("//{$ln('LegalMonetaryTotal')}/{$ln('PayableAmount')}"));
            $aus['steuer_cent'] = $cent($text("/{$ln('Invoice')}/{$ln('TaxTotal')}/{$ln('TaxAmount')}"));
            $aus['verwendungszweck'] = $text("//{$ln('PaymentMeans')}/{$ln('PaymentID')}");
            foreach ($x->query("/{$ln('Invoice')}/{$ln('InvoiceLine')}") as $z) {
                $aus['positionen'][] = ['name' => $text(".//{$ln('Item')}/{$ln('Name')}", $z), 'menge' => $text("./{$ln('InvoicedQuantity')}", $z),
                    'einzel_cent' => $cent($text(".//{$ln('Price')}/{$ln('PriceAmount')}", $z)), 'summe_cent' => $cent($text("./{$ln('LineExtensionAmount')}", $z))];
            }
            foreach ($x->query("/{$ln('Invoice')}/{$ln('TaxTotal')}/{$ln('TaxSubtotal')}") as $t) {
                $aus['steuern'][] = ['satz' => $text(".//{$ln('Percent')}", $t), 'betrag_cent' => $cent($text("./{$ln('TaxAmount')}", $t))];
            }
        }
        $aus['positionen'] = array_slice($aus['positionen'], 0, 200);

        return $aus;
    }

    private function xmlAusPdf(string $pdf): ?string
    {
        if (preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $pdf, $m)) {
            foreach ($m[1] as $roh) {
                foreach ([$roh, @gzuncompress($roh) ?: null, @gzinflate(substr($roh, 2)) ?: null] as $kandidat) {
                    if (is_string($kandidat) && str_contains($kandidat, 'CrossIndustryInvoice')) {
                        return $kandidat;
                    }
                }
            }
        }

        return null;
    }

    private function parse(string $xml): ?array
    {
        $dom = new DOMDocument();
        $vorher = libxml_use_internal_errors(true);
        $ok = $dom->loadXML($xml, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_use_internal_errors($vorher);
        if (! $ok) {
            return null;
        }
        $x = new DOMXPath($dom);
        $root = $dom->documentElement->localName;
        $w = fn (string $pfad) => trim((string) ($x->query($pfad)->item(0)?->textContent ?? ''));
        $ln = fn (string $n) => "*[local-name()='$n']";
        if ($root === 'CrossIndustryInvoice') {
            $erg = [
                'rechnungsnummer' => $w("//{$ln('ExchangedDocument')}/{$ln('ID')}"),
                'rechnungsdatum' => $this->datum($w("//{$ln('ExchangedDocument')}/{$ln('IssueDateTime')}//{$ln('DateTimeString')}")),
                'lieferant' => $w("//{$ln('SellerTradeParty')}/{$ln('Name')}"),
                'faelligkeit' => $this->datum($w("//{$ln('SpecifiedTradePaymentTerms')}//{$ln('DueDateDateTime')}//{$ln('DateTimeString')}")),
                'betrag' => $w("//{$ln('SpecifiedTradeSettlementHeaderMonetarySummation')}/{$ln('GrandTotalAmount')}"),
                'iban' => $w("//{$ln('PayeePartyCreditorFinancialAccount')}/{$ln('IBANID')}"),
            ];
        } elseif ($root === 'Invoice') {
            $erg = [
                'rechnungsnummer' => $w("/{$ln('Invoice')}/{$ln('ID')}"),
                'rechnungsdatum' => $this->datum($w("/{$ln('Invoice')}/{$ln('IssueDate')}")),
                'lieferant' => $w("//{$ln('AccountingSupplierParty')}//{$ln('PartyName')}/{$ln('Name')}") ?: $w("//{$ln('AccountingSupplierParty')}//{$ln('RegistrationName')}"),
                'faelligkeit' => $this->datum($w("/{$ln('Invoice')}/{$ln('DueDate')}")),
                'betrag' => $w("//{$ln('LegalMonetaryTotal')}/{$ln('PayableAmount')}"),
                'iban' => $w("//{$ln('PayeeFinancialAccount')}/{$ln('ID')}"),
            ];
        } else {
            return null;
        }
        $aus = [];
        foreach (['lieferant', 'rechnungsnummer', 'rechnungsdatum', 'faelligkeit'] as $k) {
            if ($erg[$k] !== '' && $erg[$k] !== null) {
                $aus[$k] = $erg[$k];
            }
        }
        if (preg_match('/^\d+(\.\d{1,4})?$/', $erg['betrag'])) {
            $aus['betrag_cent'] = (int) round(((float) $erg['betrag']) * 100);
        }
        if ($erg['iban'] !== '' && preg_match('/^[A-Z]{2}\d{2}[A-Z0-9 ]{10,30}$/', strtoupper($erg['iban']))) {
            $aus['iban'] = strtoupper(str_replace(' ', '', $erg['iban']));
        }

        return $aus ?: null;
    }

    private function datum(string $s): ?string
    {
        $s = preg_replace('/\D/', '', $s);
        if (strlen($s) >= 8 && checkdate((int) substr($s, 4, 2), (int) substr($s, 6, 2), (int) substr($s, 0, 4))) {
            return substr($s, 0, 4).'-'.substr($s, 4, 2).'-'.substr($s, 6, 2);
        }

        return null;
    }
}

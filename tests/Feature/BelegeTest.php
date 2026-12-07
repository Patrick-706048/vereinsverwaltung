<?php

namespace Tests\Feature;

use App\Enums\Funktion;
use App\Http\Controllers\BelegController;
use App\Models\Beleg;
use App\Models\User;
use App\Services\ERechnung;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BelegeTest extends TestCase
{
    use RefreshDatabase;

    private const CII = '<?xml version="1.0"?><rsm:CrossIndustryInvoice xmlns:rsm="urn:un:unece:uncefact:data:standard:CrossIndustryInvoice:100" xmlns:ram="urn:un:unece:uncefact:data:standard:ReusableAggregateBusinessInformationEntity:100" xmlns:udt="urn:un:unece:uncefact:data:standard:UnqualifiedDataType:100">
<rsm:ExchangedDocument><ram:ID>RE-2026-114</ram:ID><ram:IssueDateTime><udt:DateTimeString format="102">20261205</udt:DateTimeString></ram:IssueDateTime></rsm:ExchangedDocument>
<rsm:SupplyChainTradeTransaction><ram:ApplicableHeaderTradeAgreement><ram:SellerTradeParty><ram:Name>Technikverleih Beispiel GmbH</ram:Name></ram:SellerTradeParty></ram:ApplicableHeaderTradeAgreement>
<ram:ApplicableHeaderTradeSettlement><ram:SpecifiedTradeSettlementPaymentMeans><ram:PayeePartyCreditorFinancialAccount><ram:IBANID>DE02120300000000202051</ram:IBANID></ram:PayeePartyCreditorFinancialAccount></ram:SpecifiedTradeSettlementPaymentMeans>
<ram:SpecifiedTradePaymentTerms><ram:DueDateDateTime><udt:DateTimeString format="102">20261219</udt:DateTimeString></ram:DueDateDateTime></ram:SpecifiedTradePaymentTerms>
<ram:SpecifiedTradeSettlementHeaderMonetarySummation><ram:GrandTotalAmount>310.50</ram:GrandTotalAmount></ram:SpecifiedTradeSettlementHeaderMonetarySummation></ram:ApplicableHeaderTradeSettlement></rsm:SupplyChainTradeTransaction></rsm:CrossIndustryInvoice>';

    private const UBL = '<?xml version="1.0"?><Invoice xmlns="urn:oasis:names:specification:ubl:schema:xsd:Invoice-2" xmlns:cac="urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2" xmlns:cbc="urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2">
<cbc:ID>UBL-7</cbc:ID><cbc:IssueDate>2026-11-30</cbc:IssueDate><cbc:DueDate>2026-12-14</cbc:DueDate>
<cac:AccountingSupplierParty><cac:Party><cac:PartyName><cbc:Name>Druckerei Muster</cbc:Name></cac:PartyName></cac:Party></cac:AccountingSupplierParty>
<cac:LegalMonetaryTotal><cbc:PayableAmount currencyID="EUR">89.90</cbc:PayableAmount></cac:LegalMonetaryTotal></Invoice>';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function nutzer(Funktion ...$f): User
    {
        return User::factory()->mitZweiFaktor()->create(['funktionen' => array_map(fn ($x) => $x->value, $f)]);
    }

    private function hochladen(User $u, array $felder = [], ?UploadedFile $datei = null)
    {
        return $this->actingAs($u)->post('/belege', $felder + ['datei' => $datei ?? UploadedFile::fake()->createWithContent('r.pdf', "%PDF-1.4\nBeleg\n%%EOF"),
            'status' => 'unbezahlt', 'titel' => 'Leuchtmittel', 'betrag' => '42,90', 'rechnungsdatum' => '2026-12-01']);
    }

    public function test_betraege(): void
    {
        $this->assertSame(4290, BelegController::betragZuCent('42,90'));
        $this->assertSame(123456, BelegController::betragZuCent('1.234,56 €'));
        $this->assertSame(1050, BelegController::betragZuCent('10.5'));
        $this->assertNull(BelegController::betragZuCent('-5'));
        $this->assertNull(BelegController::betragZuCent('abc'));
        $this->assertNull(BelegController::betragZuCent('0'));
    }

    public function test_e_rechnung_cii_ubl_und_pdf_werden_gelesen(): void
    {
        $e = new ERechnung();
        $a = $e->auslesen(self::CII, 'text/xml');
        $this->assertSame(31050, $a['betrag_cent']);
        $this->assertSame('2026-12-05', $a['rechnungsdatum']);
        $this->assertSame('2026-12-19', $a['faelligkeit']);
        $this->assertSame('Technikverleih Beispiel GmbH', $a['lieferant']);
        $this->assertSame('DE02120300000000202051', $a['iban']);
        $b = $e->auslesen(self::UBL, 'text/xml');
        $this->assertSame(8990, $b['betrag_cent']);
        $this->assertSame('Druckerei Muster', $b['lieferant']);
        $pdf = "%PDF-1.4\n1 0 obj\n<< /Type /EmbeddedFile /Filter /FlateDecode >>\nstream\n".gzcompress(self::CII)."\nendstream\nendobj\n%%EOF";
        $this->assertSame(31050, $e->auslesen($pdf, 'application/pdf')['betrag_cent']);
        $this->assertNull($e->auslesen('%PDF-1.4 nichts drin', 'application/pdf'));
        $this->assertNull($e->auslesen('<html><body/></html>', 'text/xml'));
    }

    public function test_hochladen_fuellt_aus_e_rechnung_und_protokolliert(): void
    {
        $u = $this->nutzer(Funktion::BelegeErfassen);
        $r = $this->actingAs($u)->post('/belege', ['datei' => UploadedFile::fake()->createWithContent('rechnung.xml', self::CII), 'status' => 'privat_gezahlt']);
        $b = Beleg::firstOrFail();
        $r->assertRedirect(route('belege.show', $b));
        $this->assertSame(31050, $b->betrag_cent);
        $this->assertTrue($b->e_rechnung);
        $this->assertSame('privat_gezahlt', $b->status);
        $this->assertSame(1, $b->protokoll()->count());
        Storage::disk('local')->assertExists($b->datei_pfad);
        $this->assertSame(64, strlen($b->datei_sha256));
    }

    public function test_eingaben_ueberschreiben_und_pflichtfelder(): void
    {
        $u = $this->nutzer(Funktion::BelegeErfassen);
        $this->hochladen($u, ['betrag' => '', 'titel' => ''])->assertSessionHasErrors(['betrag', 'titel']);
        $this->hochladen($u, ['status' => 'erstattet'])->assertSessionHasErrors('status');
        $this->hochladen($u, [], UploadedFile::fake()->create('virus.exe', 10))->assertSessionHasErrors('datei');
        $this->hochladen($u)->assertSessionHasNoErrors();
        $this->assertSame(1, Beleg::count());
    }

    public function test_rechte_und_sichtbarkeit(): void
    {
        $a = $this->nutzer(Funktion::BelegeErfassen);
        $b = $this->nutzer(Funktion::BelegeErfassen);
        $kasse = $this->nutzer(Funktion::BelegeErstatten);
        $this->actingAs($this->nutzer())->get('/belege')->assertForbidden();
        $this->hochladen($a);
        $beleg = Beleg::first();
        $this->actingAs($b)->get("/belege/{$beleg->id}")->assertForbidden();
        $this->actingAs($b)->get("/belege/{$beleg->id}/datei")->assertForbidden();
        $this->actingAs($a)->get("/belege/{$beleg->id}/datei")->assertOk();
        $this->actingAs($kasse)->get("/belege/{$beleg->id}")->assertOk()->assertSee('Leuchtmittel');
        $this->actingAs($b)->get('/belege')->assertDontSee('Leuchtmittel');
    }

    public function test_statusablauf_und_vier_augen(): void
    {
        $anna = $this->nutzer(Funktion::BelegeErfassen);
        $kasse = $this->nutzer(Funktion::BelegeErstatten);
        $kasse2 = $this->nutzer(Funktion::BelegeErstatten);
        $this->hochladen($anna);
        $b = Beleg::first();
        $this->actingAs($anna)->patch("/belege/{$b->id}/status", ['aktion' => 'privat_gezahlt'])->assertSessionHasNoErrors();
        $this->assertSame('privat_gezahlt', $b->fresh()->status);
        $this->actingAs($anna)->patch("/belege/{$b->id}/status", ['aktion' => 'erstattet'])->assertForbidden();
        $this->actingAs($kasse)->patch("/belege/{$b->id}/status", ['aktion' => 'erstattet'])->assertSessionHasNoErrors();
        $b->refresh();
        $this->assertSame('erstattet', $b->status);
        $this->assertSame($kasse->id, $b->erstattet_von_user_id);
        $this->actingAs($kasse)->patch("/belege/{$b->id}/status", ['aktion' => 'erstattet'])->assertSessionHasErrors('aktion');

        // eigene Auslage der Kasse braucht eine zweite Person
        $this->actingAs($kasse)->post('/belege', ['datei' => UploadedFile::fake()->createWithContent('r.pdf', "%PDF-1.4\n%%EOF"), 'status' => 'privat_gezahlt',
            'titel' => 'Eigene Auslage', 'betrag' => '10', 'rechnungsdatum' => '2026-12-01'])->assertForbidden();
        $kasse->update(['funktionen' => [Funktion::BelegeErstatten->value, Funktion::BelegeErfassen->value]]);
        $this->actingAs($kasse)->post('/belege', ['datei' => UploadedFile::fake()->createWithContent('r.pdf', "%PDF-1.4\n%%EOF"), 'status' => 'privat_gezahlt',
            'titel' => 'Eigene Auslage', 'betrag' => '10', 'rechnungsdatum' => '2026-12-01']);
        $eigene = Beleg::where('titel', 'Eigene Auslage')->first();
        $this->actingAs($kasse)->patch("/belege/{$eigene->id}/status", ['aktion' => 'erstattet'])->assertSessionHasErrors('aktion');
        $this->actingAs($kasse2)->patch("/belege/{$eigene->id}/status", ['aktion' => 'erstattet'])->assertSessionHasNoErrors();
        $this->assertSame('erstattet', $eigene->fresh()->status);
    }

    public function test_vom_verein_bezahlt_nur_durch_kasse_und_storno_bleibt_erhalten(): void
    {
        $anna = $this->nutzer(Funktion::BelegeErfassen);
        $kasse = $this->nutzer(Funktion::BelegeErstatten);
        $this->hochladen($anna);
        $b = Beleg::first();
        $this->actingAs($anna)->patch("/belege/{$b->id}/status", ['aktion' => 'vom_verein_bezahlt'])->assertForbidden();
        $this->actingAs($kasse)->patch("/belege/{$b->id}/status", ['aktion' => 'vom_verein_bezahlt']);
        $this->assertNotNull($b->fresh()->bezahlt_am);
        $this->actingAs($anna)->post("/belege/{$b->id}/storno", ['grund' => 'x'])->assertForbidden();
        $this->actingAs($kasse)->post("/belege/{$b->id}/storno", ['grund' => 'Doppelt erfasst']);
        $this->assertNotNull($b->fresh()->storniert_am);
        $this->assertSame(1, Beleg::count(), 'Belege werden nie gelöscht');
        $this->actingAs($kasse)->patch("/belege/{$b->id}/status", ['aktion' => 'erstattet'])->assertSessionHasErrors('aktion');
    }

    public function test_csv_export_und_formelschutz(): void
    {
        $anna = $this->nutzer(Funktion::BelegeErfassen);
        $kasse = $this->nutzer(Funktion::BelegeErstatten);
        $this->hochladen($anna, ['titel' => '=HYPERLINK("http://x")', 'rechnungsdatum' => now()->year.'-03-01']);
        $this->actingAs($anna)->get('/belege/export')->assertForbidden();
        $csv = $this->actingAs($kasse)->get('/belege/export?jahr='.now()->year)->assertOk()->getContent();
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringContainsString('42,90', $csv);
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
    }

    private const CII_MIT_POSITION = '<?xml version="1.0"?><rsm:CrossIndustryInvoice xmlns:rsm="urn:un:unece:uncefact:data:standard:CrossIndustryInvoice:100" xmlns:ram="urn:un:unece:uncefact:data:standard:ReusableAggregateBusinessInformationEntity:100" xmlns:udt="urn:un:unece:uncefact:data:standard:UnqualifiedDataType:100">
<rsm:ExchangedDocument><ram:ID>2027-0001</ram:ID><ram:IssueDateTime><udt:DateTimeString format="102">20270105</udt:DateTimeString></ram:IssueDateTime></rsm:ExchangedDocument>
<rsm:SupplyChainTradeTransaction>
<ram:IncludedSupplyChainTradeLineItem><ram:SpecifiedTradeProduct><ram:Name>Hosting Starter</ram:Name></ram:SpecifiedTradeProduct><ram:SpecifiedLineTradeAgreement><ram:NetPriceProductTradePrice><ram:ChargeAmount>10.00</ram:ChargeAmount></ram:NetPriceProductTradePrice></ram:SpecifiedLineTradeAgreement><ram:SpecifiedLineTradeDelivery><ram:BilledQuantity unitCode="C62">12</ram:BilledQuantity></ram:SpecifiedLineTradeDelivery><ram:SpecifiedLineTradeSettlement><ram:SpecifiedTradeSettlementLineMonetarySummation><ram:LineTotalAmount>120.00</ram:LineTotalAmount></ram:SpecifiedTradeSettlementLineMonetarySummation></ram:SpecifiedLineTradeSettlement></ram:IncludedSupplyChainTradeLineItem>
<ram:ApplicableHeaderTradeAgreement><ram:SellerTradeParty><ram:Name>STRATO GmbH</ram:Name></ram:SellerTradeParty><ram:BuyerTradeParty><ram:Name>Beispielverein e.V.</ram:Name></ram:BuyerTradeParty></ram:ApplicableHeaderTradeAgreement>
<ram:ApplicableHeaderTradeSettlement><ram:PaymentReference>RE2027-0001</ram:PaymentReference><ram:ApplicableTradeTax><ram:CalculatedAmount>22.80</ram:CalculatedAmount><ram:RateApplicablePercent>19</ram:RateApplicablePercent></ram:ApplicableTradeTax>
<ram:SpecifiedTradeSettlementHeaderMonetarySummation><ram:TaxBasisTotalAmount>120.00</ram:TaxBasisTotalAmount><ram:TaxTotalAmount currencyID="EUR">22.80</ram:TaxTotalAmount><ram:GrandTotalAmount>142.80</ram:GrandTotalAmount></ram:SpecifiedTradeSettlementHeaderMonetarySummation></ram:ApplicableHeaderTradeSettlement></rsm:SupplyChainTradeTransaction></rsm:CrossIndustryInvoice>';

    public function test_xml_und_pdf_zusammen_original_und_lesekopie(): void
    {
        $u = $this->nutzer(Funktion::BelegeErfassen);
        $xml = UploadedFile::fake()->createWithContent('rechnung.xml', self::CII_MIT_POSITION);
        $pdf = UploadedFile::fake()->createWithContent('rechnung.pdf', "%PDF-1.4\nLesbar\n%%EOF");
        // Reihenfolge egal: das XML wird als Original erkannt
        $this->actingAs($u)->post('/belege', ['datei' => [$pdf, $xml], 'status' => 'unbezahlt'])->assertSessionHasNoErrors();
        $b = Beleg::firstOrFail();
        $this->assertSame('rechnung.xml', $b->datei_name);
        $this->assertSame('rechnung.pdf', $b->lesekopie_name);
        $this->assertTrue($b->e_rechnung);
        $this->assertSame(14280, $b->betrag_cent);
        $this->assertSame('STRATO GmbH', $b->lieferant);
        $this->assertSame(hash('sha256', self::CII_MIT_POSITION), $b->datei_sha256, 'Original unverändert, Prüfsumme stimmt');
        Storage::disk('local')->assertExists($b->lesekopie_pfad);
        $this->assertSame('Hosting Starter', $b->rechnungsdetails['positionen'][0]['name']);
        $seite = $this->actingAs($u)->get("/belege/{$b->id}")->assertOk();
        $seite->assertSee('Original (rechtsverbindlich)')->assertSee('Lesbare Kopie')->assertSee('Inhalt der E-Rechnung')->assertSee('Hosting Starter')->assertSee('142,80')->assertSee('Umsatzsteuer 19');
        $this->actingAs($u)->get("/belege/{$b->id}/lesekopie")->assertOk();
        $this->actingAs($this->nutzer(Funktion::BelegeErfassen))->get("/belege/{$b->id}/lesekopie")->assertForbidden();
        $this->assertTrue($b->protokoll()->first()->details['mit_lesekopie']);
    }

    public function test_nur_xml_wird_lesbar_dargestellt_und_drei_dateien_sind_nicht_erlaubt(): void
    {
        $u = $this->nutzer(Funktion::BelegeErfassen);
        $this->actingAs($u)->post('/belege', ['datei' => UploadedFile::fake()->createWithContent('r.xml', self::CII_MIT_POSITION), 'status' => 'unbezahlt'])->assertSessionHasNoErrors();
        $b = Beleg::firstOrFail();
        $this->assertNull($b->lesekopie_pfad);
        $this->actingAs($u)->get("/belege/{$b->id}")->assertSee('Inhalt der E-Rechnung')->assertSee('RE2027-0001');
        $drei = array_map(fn ($i) => UploadedFile::fake()->createWithContent("d$i.pdf", "%PDF-1.4\n%%EOF"), [1, 2, 3]);
        $this->actingAs($u)->post('/belege', ['datei' => $drei, 'status' => 'unbezahlt', 'titel' => 'x', 'betrag' => '1', 'rechnungsdatum' => '2027-01-01'])->assertSessionHasErrors('datei');
        $zwei = [UploadedFile::fake()->createWithContent('a.xml', self::CII_MIT_POSITION), UploadedFile::fake()->createWithContent('b.xml', self::CII)];
        $this->actingAs($u)->post('/belege', ['datei' => $zwei, 'status' => 'unbezahlt'])->assertSessionHasErrors('datei');
        $this->assertSame(1, Beleg::count());
    }
}

<?php

namespace App\Services;

use App\Enums\NachweisArt;
use App\Mail\NachweisBestaetigung;
use App\Mail\NachweisEinladung;
use App\Mail\NachweisKopie;
use App\Models\Nachweis;
use App\Models\NachweisText;
use App\Models\Person;
use App\Models\Projekt;
use App\Models\User;
use Dompdf\Dompdf;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class NachweisService
{
    public const GUELTIG_TAGE = 30;

    public function tokenHash(string $token): string
    {
        return hash('sha256', $token);
    }

    /** Bereits gültig unterschrieben (nicht widerrufen) für diese Person, Art und Projekt oder Jahr? */
    public function bereitsUnterschrieben(Person $person, NachweisArt $art, ?Projekt $projekt, int $jahr): bool
    {
        return $this->abfrage($person, $art, $projekt, $jahr)->whereNotNull('unterzeichnet_am')->whereNull('widerrufen_am')->exists();
    }

    private function abfrage(Person $person, NachweisArt $art, ?Projekt $projekt, int $jahr)
    {
        $q = Nachweis::where('person_id', $person->id)->where('art', $art->value);

        return $art->jeProjekt() ? $q->where('projekt_id', $projekt?->id) : $q->where('jahr', $jahr);
    }

    /** Legt einen Nachweis an oder erneuert den offenen und gibt ihn mit dem Klartext-Token zurück. Null, wenn nichts zu tun ist. */
    public function vorbereiten(Person $person, NachweisArt $art, ?Projekt $projekt, ?int $jahr = null): ?array
    {
        $jahr ??= $projekt?->nachweisJahr() ?? (int) now()->year;
        if ($person->gesperrt_am) {
            throw new RuntimeException($person->name.' ist gesperrt (Löschung beantragt), es werden keine Nachweise mehr angelegt.');
        }
        $text = NachweisText::aktuell($art) ?? throw new RuntimeException('Für '.$art->bezeichnung().' ist noch kein Text hinterlegt.');
        if ($art->jeProjekt() && ! $projekt) {
            throw new RuntimeException('Für diese Erlaubnis wird ein Projekt gebraucht.');
        }
        if ($this->bereitsUnterschrieben($person, $art, $projekt, $jahr)) {
            return null;
        }
        $token = Str::random(48);
        $nachweis = $this->abfrage($person, $art, $projekt, $jahr)->whereNull('unterzeichnet_am')->first() ?? new Nachweis([
            'art' => $art->value, 'person_id' => $person->id, 'projekt_id' => $art->jeProjekt() ? $projekt->id : null, 'jahr' => $art->jeProjekt() ? null : $jahr]);
        $nachweis->fill(['text_id' => $text->id, 'token_hash' => $this->tokenHash($token), 'gueltig_bis' => now()->addDays(self::GUELTIG_TAGE),
            'text_gerendert' => $this->platzhalter($text->text, $person, $nachweis->projekt_id ? $projekt : null, $jahr),
            'hinweise_gerendert' => $text->hinweise ? $this->platzhalter($text->hinweise, $person, $nachweis->projekt_id ? $projekt : null, $jahr) : null,
            'zusatzfrage_gerendert' => $text->zusatzfrage])->save();

        return [$nachweis, $token];
    }

    /** Verschickt die Einladung. Gibt false zurück, wenn keine Adresse bekannt ist. */
    public function einladen(Person $person, NachweisArt $art, ?Projekt $projekt, ?int $jahr = null): string
    {
        $paar = $this->vorbereiten($person, $art, $projekt, $jahr);
        if ($paar === null) {
            return 'bereits';
        }
        [$nachweis, $token] = $paar;
        if ($nachweis->abgelehnt_am) {
            return 'abgelehnt'; // wer abgelehnt hat, wird nicht erneut angeschrieben
        }
        $adresse = $person->empfaenger();
        if (! $adresse) {
            return 'keine_adresse';
        }
        Mail::to($adresse)->send(new NachweisEinladung($nachweis->load('person', 'projekt', 'text'), $token));
        $nachweis->update(['gesendet_am' => now()]);

        return 'gesendet';
    }

    /** Vor-Ort-Nachweis: legt einen offenen Nachweis ohne Mail an. */
    public function fuerVorOrt(Person $person, NachweisArt $art, ?Projekt $projekt, ?int $jahr = null): Nachweis
    {
        $paar = $this->vorbereiten($person, $art, $projekt, $jahr);
        if ($paar === null) {
            throw new RuntimeException('Für diese Person liegt schon eine gültige Unterschrift vor.');
        }
        $paar[0]->update(['token_hash' => null]);

        return $paar[0];
    }

    /** Die Fotoerlaubnis ist freiwillig: ein Nein wird festgehalten, ohne Unterschrift und ohne Dokument. */
    public function ablehnen(Nachweis $nachweis, string $name, bool $sorgeberechtigt, string $weg, ?User $erfasstVon = null): void
    {
        if ($nachweis->artEnum() !== NachweisArt::Foto || ! in_array($nachweis->status(), ['offen', 'nicht erteilt'], true)) {
            throw new RuntimeException('Hier kann nichts abgelehnt werden.');
        }
        $nachweis->update(['abgelehnt_am' => now(), 'unterzeichner_name' => $name, 'sorgeberechtigt' => $sorgeberechtigt, 'weg' => $weg, 'erfasst_von_user_id' => $erfasstVon?->id]);
    }

    /** Prüft und speichert die Unterschrift, erzeugt das Dokument und verschickt Kopie oder Bestätigung. */
    public function unterzeichnen(Nachweis $nachweis, string $name, string $pngDataUrl, bool $sorgeberechtigt, ?bool $oeffentlich, string $weg, ?User $erfasstVon = null): void
    {
        // „nicht erteilt“ darf sich die Person vor Ort noch anders überlegen
        if (! in_array($nachweis->status(), ['offen', 'nicht erteilt'], true)) {
            throw new RuntimeException('Dieser Nachweis kann nicht mehr unterschrieben werden.');
        }
        $png = $this->pngPruefen($pngDataUrl);
        $pfad = "nachweise/unterschriften/{$nachweis->id}.png";
        Storage::disk('local')->put($pfad, $png);
        $nachweis->update(['unterzeichnet_am' => now(), 'abgelehnt_am' => null, 'unterzeichner_name' => $name, 'sorgeberechtigt' => $sorgeberechtigt,
            'zustimmung_oeffentlich' => $oeffentlich, 'weg' => $weg, 'erfasst_von_user_id' => $erfasstVon?->id,
            'unterschrift_pfad' => $pfad]);
        $dokument = "nachweise/dokumente/{$nachweis->id}.pdf";
        Storage::disk('local')->put($dokument, $this->pdf($nachweis->fresh(['person', 'projekt', 'text']), $png));
        $nachweis->update(['dokument_pfad' => $dokument]);

        $adresse = $nachweis->person->empfaenger();
        if ($adresse) {
            $nachweis->refresh()->load('person', 'projekt', 'text');
            Mail::to($adresse)->send($nachweis->artEnum()->kopieAnPerson() ? new NachweisKopie($nachweis) : new NachweisBestaetigung($nachweis));
        }
    }

    /** Erwartet ein PNG als Data-URL, mit sichtbarem Strich und begrenzter Größe. Gibt die Rohdaten zurück. */
    public function pngPruefen(string $dataUrl): string
    {
        if (! preg_match('#^data:image/png;base64,([A-Za-z0-9+/=]+)$#', $dataUrl, $m) || strlen($m[1]) > 400_000) {
            throw new RuntimeException('Die Unterschrift ist ungültig.');
        }
        $png = base64_decode($m[1], true);
        $info = $png === false ? false : @getimagesizefromstring($png);
        if (! $info || $info[2] !== IMAGETYPE_PNG || $info[0] > 2400 || $info[1] > 1200) {
            throw new RuntimeException('Die Unterschrift ist ungültig.');
        }
        $bild = @imagecreatefromstring($png);
        if (! $bild) {
            throw new RuntimeException('Die Unterschrift ist ungültig.');
        }
        $sichtbar = 0;
        for ($x = 0; $x < $info[0]; $x += 2) {
            for ($y = 0; $y < $info[1]; $y += 2) {
                if (((imagecolorat($bild, $x, $y) >> 24) & 0x7F) < 100 && ++$sichtbar >= 15) {
                    return $png;
                }
            }
        }
        throw new RuntimeException('Bitte unterschreibe im Feld.');
    }

    /** Ersetzt {projekt_name}, {projekt_termin}, {projekt_details}, {person_name}, {verein}, {jahr}. Der fertige Text wird mit dem Nachweis gespeichert. */
    public function platzhalter(string $text, Person $person, ?Projekt $projekt, int $jahr): string
    {
        return strtr($text, [
            '{projekt_name}' => $projekt?->name ?? '', '{projekt_termin}' => $projekt?->termin->format('d.m.Y') ?? '', '{projekt_details}' => $projekt?->beschreibung ?? '',
            '{person_name}' => $person->name, '{verein}' => (string) config('app.verein_name'), '{jahr}' => (string) $jahr]);
    }

    private function pdf(Nachweis $n, string $png): string
    {
        $html = view('pdf.nachweis', ['n' => $n, 'unterschrift' => 'data:image/png;base64,'.base64_encode($png), 'verein' => config('app.verein_name')])->render();
        $dompdf = new Dompdf();
        $dompdf->setOptions((new \Dompdf\Options())->set('isRemoteEnabled', false)->set('isPhpEnabled', false));
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4');
        $dompdf->render();

        return $dompdf->output();
    }

    /** Statusübersicht für ein Projekt: je Beteiligter und Art der aktuelle Stand. */
    public function matrix(Projekt $projekt, int $jahr): array
    {
        $personen = $projekt->beteiligte()->orderBy('name')->get();
        $alle = Nachweis::whereIn('person_id', $personen->pluck('id'))
            ->where(fn ($q) => $q->where('projekt_id', $projekt->id)->orWhere('jahr', $jahr))->get();
        $zeilen = [];
        foreach ($personen as $p) {
            $zeile = ['person' => $p, 'stand' => []];
            foreach (NachweisArt::cases() as $art) {
                $treffer = $alle->where('person_id', $p->id)->where('art', $art->value)
                    ->filter(fn ($n) => $art->jeProjekt() ? $n->projekt_id === $projekt->id : $n->jahr === $jahr)->sortByDesc('id');
                $zeile['stand'][$art->value] = $treffer->first();
            }
            $zeilen[] = $zeile;
        }

        return $zeilen;
    }
}

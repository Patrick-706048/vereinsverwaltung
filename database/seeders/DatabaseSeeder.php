<?php

namespace Database\Seeders;

use App\Enums\Funktion;
use App\Models\Aufgabe;
use App\Models\Beitrittsantrag;
use App\Models\Beleg;
use App\Models\Feedback;
use App\Models\Kuendigung;
use Illuminate\Support\Facades\Storage;
use App\Models\Bereich;
use App\Enums\NachweisArt;
use App\Models\NachweisText;
use App\Models\Person;
use App\Models\Projekt;
use App\Models\Projektreihe;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Erfundene Testdaten. Läuft nie in Produktion. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->error('Testdaten laufen nicht in Produktion.');

            return;
        }

        $alle = array_map(fn (Funktion $f) => $f->value, Funktion::cases());
        $anna = User::create(['name' => 'Anna Beispiel', 'email' => 'anna@example.test', 'password' => 'test-passwort-1', 'funktionen' => $alle,
            'totp_secret' => 'JBSWY3DPEHPK3PXP', 'totp_bestaetigt_am' => now()]);
        $ben = User::create(['name' => 'Ben Muster', 'email' => 'ben@example.test', 'password' => 'test-passwort-1',
            'funktionen' => [Funktion::BelegeErfassen->value, Funktion::BelegeErstatten->value, Funktion::AufgabenBearbeiten->value]]);

        foreach (NachweisArt::cases() as $art) {
            NachweisText::create(['art' => $art->value, 'version' => 1, 'titel' => $art->bezeichnung().' (Platzhalter)',
                'text' => "Dies ist ein Platzhaltertext nur für die Testumgebung.\nDer echte Wortlaut wird vom Vorstand festgelegt.", 'erstellt_von_user_id' => $anna->id]);
        }
        // Optional: bereinigte Beispieltexte (ohne Namen und Telefonnummern) aus dem Einspielordner der Testumgebung
        if (is_file('/deploy/texte/foto-erklaerung.txt')) {
            NachweisText::create(['art' => 'foto', 'version' => 2, 'titel' => 'Einverständniserklärung zu Foto- und/oder Filmaufnahmen', 'text' => trim(file_get_contents('/deploy/texte/foto-erklaerung.txt')),
                'hinweise' => is_file('/deploy/texte/foto-hinweise.txt') ? trim(file_get_contents('/deploy/texte/foto-hinweise.txt')) : null, 'erstellt_von_user_id' => $anna->id]);
        }
        $reihe = Projektreihe::create(['name' => 'Theater']);
        $vb = $reihe->vorlageBereiche()->create(['name' => 'Presse und Werbung']);
        $vb->aufgaben()->create(['titel' => 'Plakate bestellen', 'tage_vor_termin' => 70]);
        $vb->aufgaben()->create(['titel' => 'Pressemitteilung versenden', 'tage_vor_termin' => 21]);
        $projekt = Projekt::create(['projektreihe_id' => $reihe->id, 'name' => 'Beispielstück', 'termin' => now()->addDays(120)]);
        Projekt::create(['projektreihe_id' => $reihe->id, 'name' => 'Altes Beispielstück', 'termin' => now()->subYear()]);

        // Rollen im Verein als Testnutzer, alle mit eingerichtetem Zwei-Faktor (fester Testschlüssel)
        $rollen = [];
        foreach ([['Vera Vorstand', 'vera@example.test', 'vorstand1'], ['Viktor Vize', 'viktor@example.test', 'vorstand2'], ['Susanne Schriftführerin', 'susanne@example.test', 'schrift'],
            ['Karl Kassier', 'karl@example.test', 'kasse'], ['Berta Beisitzerin', 'berta@example.test', 'beisitz']] as [$name, $mail, $rolle]) {
            $rollen[$rolle] = User::create(['name' => $name, 'email' => $mail, 'password' => 'test-passwort-1', 'totp_secret' => 'JBSWY3DPEHPK3PXP', 'totp_bestaetigt_am' => now(),
                'funktionen' => array_map(fn ($f) => $f->value, config('rollen.'.$rolle.'.funktionen'))]);
        }

        $paula = User::create(['name' => 'Paula Leitung', 'email' => 'paula@example.test', 'password' => 'test-passwort-1', 'totp_secret' => 'JBSWY3DPEHPK3PXP', 'totp_bestaetigt_am' => now(), 'funktionen' => []]);
        $projekt->update(['leitung_user_id' => $paula->id]);

        $technik = Bereich::create(['projekt_id' => $projekt->id, 'name' => 'Technik und Sicherheit', 'verantwortlich_user_id' => $rollen['vorstand2']->id]);
        $kasse = Bereich::create(['projekt_id' => $projekt->id, 'name' => 'Kasse und Finanzen', 'verantwortlich_user_id' => $rollen['kasse']->id]);
        $buehne = Bereich::create(['projekt_id' => $projekt->id, 'name' => 'Bühne und Kulisse', 'verantwortlich_user_id' => $rollen['beisitz']->id]);
        $verwaltung = Bereich::create(['projekt_id' => $projekt->id, 'name' => 'Protokoll und Verwaltung', 'verantwortlich_user_id' => $rollen['schrift']->id]);
        $presse = Bereich::create(['projekt_id' => $projekt->id, 'name' => 'Presse und Werbung', 'verantwortlich_user_id' => $rollen['vorstand1']->id]);
        Bereich::create(['projekt_id' => $projekt->id, 'name' => 'Kostüm und Maske']); // bewusst ohne Verantwortliche
        foreach ([[$technik, 'Gefährdungsbeurteilung aktualisieren', 60, true], [$technik, 'Sicherheitsunterweisung durchführen', 56, false],
            [$technik, 'Elektroprüfung der Scheinwerfer', 42, false], [$kasse, 'Eintrittspreise festlegen', 119, false],
            [$kasse, 'Wechselgeld bestellen', 7, false], [$kasse, 'Abrechnung nach dem Projekt', -14, false],
            [$buehne, 'Kulissen bauen', 45, false], [$buehne, 'Requisitenliste abgleichen', 30, false], [$buehne, 'Bühne aufbauen', 5, false],
            [$verwaltung, 'Einladung zur Probenwoche verschicken', 90, false], [$verwaltung, 'Protokoll der Vorstandssitzung ablegen', 20, false],
            [$presse, 'Plakate bestellen', 70, false], [$presse, 'Pressemitteilung versenden', 21, false]] as [$bereich, $titel, $tage, $fertig]) {
            Aufgabe::create(['bereich_id' => $bereich->id, 'titel' => $titel, 'tage_vor_termin' => $tage, 'erledigt_am' => $fertig ? now() : null]);
        }

        // Belege mit kleinen Beispieldateien: einer privat gezahlt (Beisitz), einer unbezahlt, einer schon erledigt
        $pdf = "%PDF-1.4\n1 0 obj<</Type/Catalog>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF";
        foreach ([['Leuchtmittel für die Bühne', 'Technikhandel Muster', 4290, 'privat_gezahlt', $rollen['beisitz']], ['Druckkosten Plakate', 'Druckerei Beispiel', 18900, 'unbezahlt', $rollen['vorstand1']],
            ['Gaffa-Tape und Kabelbinder', 'Baumarkt Test', 1850, 'erstattet', $rollen['beisitz']]] as $n => [$titel, $lieferant, $cent, $status, $von]) {
            Storage::disk('local')->put("belege/test/beispiel-$n.pdf", $pdf);
            Beleg::create(['titel' => $titel, 'lieferant' => $lieferant, 'betrag_cent' => $cent, 'rechnungsdatum' => now()->subDays(10 + $n), 'status' => $status, 'eingereicht_von_user_id' => $von->id,
                'datei_pfad' => "belege/test/beispiel-$n.pdf", 'datei_name' => "rechnung-$n.pdf", 'datei_mime' => 'application/pdf', 'datei_sha256' => hash('sha256', $pdf),
                'erstattet_am' => $status === 'erstattet' ? now()->subDays(3) : null, 'erstattet_von_user_id' => $status === 'erstattet' ? $rollen['kasse']->id : null]);
        }

        foreach ([['Clara Beispiel', true, '2012-05-01'], ['Dora Test', false, null], ['Emil Probe', true, null]] as [$name, $mitglied, $geb]) {
            $p = Person::create(['name' => $name, 'ist_mitglied' => $mitglied, 'geburtsdatum' => $geb, 'email' => strtolower(explode(' ', $name)[0]).'@example.test',
                'sorgeberechtigte_email' => $geb ? 'maria@example.test' : null, 'sorgeberechtigte_name' => $geb ? 'Maria Meier' : null]);
            $projekt->beteiligte()->attach($p);
        }

        // Offene Vorgänge für den Vorstand
        Beitrittsantrag::create(['name' => 'Dieter Neu', 'email' => 'dieter@example.test', 'strasse' => 'Musterweg 1', 'plz' => '12345', 'ort' => 'Beispielstadt', 'geburtsdatum' => '1955-03-02',
            'datenschutz_gelesen_am' => now(), 'bestaetigt_am' => now()->subDay(), 'status' => 'neu']);
        Kuendigung::create(['name' => 'Emil Probe', 'email' => 'emil@example.test', 'grund' => 'Zeitmangel', 'status' => 'neu', 'bestaetigt_am' => now()->subDays(2)]);
        Feedback::create(['user_id' => $rollen['vorstand2']->id, 'art' => 'wunsch', 'text' => 'Die Personenliste sollte sich nach Mitgliedsart filtern lassen.', 'status' => 'zur_freigabe',
            'vorschlag' => 'Filter in der Personenliste: alle, Mitglieder, Gäste, jugendlich, ordentlich. Aufwand klein, keine neuen Daten.']);
    }
}

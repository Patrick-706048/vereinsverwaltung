<?php

namespace App\Console\Commands;

use App\Mail\WartungsBericht;
use App\Models\Beitrittsantrag;
use App\Models\Beleg;
use App\Models\DatenschutzProtokoll;
use App\Models\Nachweis;
use App\Models\Person;
use App\Services\Anonymisierung;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Throwable;

class DatenschutzAufraeumen extends Command
{
    protected $signature = 'datenschutz:aufraeumen {--trocken : nur zählen, nichts ändern}';

    protected $description = 'Setzt die Löschfristen um (siehe config/datenschutz.php). Läuft täglich automatisch.';

    public function handle(Anonymisierung $dienst): int
    {
        $t = (bool) $this->option('trocken');
        $f = config('datenschutz');
        $z = [];
        $loesche = fn ($q) => $t ? $q->count() : $q->delete();

        // Kündigungsanträge werden nie automatisch gelöscht.
        $z['Unbestätigte Beitrittsanträge'] = $loesche(Beitrittsantrag::whereNull('bestaetigt_am')->where('created_at', '<', now()->subDays($f['unbestaetigte_beitritte_tage'])));
        $z['Abgelehnte Beitrittsanträge'] = $loesche(Beitrittsantrag::where('status', 'abgelehnt')->where('bearbeitet_am', '<', now()->subMonths($f['abgelehnte_antraege_monate'])));
        $z['Abgelaufene offene Nachweise'] = $loesche(Nachweis::whereNull('unterzeichnet_am')->whereNull('abgelehnt_am')->where('gueltig_bis', '<', now()->subDays($f['offene_nachweise_nach_ablauf_tage'])));

        $alt = \App\Models\ProjektAbschluss::whereNotNull('bericht_pfad')->where('created_at', '<', now()->subYears($f['abschlussbericht_jahre']))->get();
        if (! $t) {
            foreach ($alt as $a) {
                Storage::disk('local')->delete($a->bericht_pfad);
                $a->update(['bericht_pfad' => null]);
            }
        }
        $z['Abschlussberichte'] = $alt->count();

        $abgelaufen = Nachweis::whereNotNull('unterzeichnet_am')->get()->filter(fn ($n) => $n->aufbewahrungBis()->isPast());
        if (! $t) {
            foreach ($abgelaufen as $n) {
                $dienst->dateienLoeschen($n);
                $n->delete();
            }
        }
        $z['Nachweise nach Fristablauf'] = $abgelaufen->count();

        $z['Austritte angewendet'] = $t ? 0 : Person::austritteAnwenden();

        $faellig = $dienst->faellig();
        if (! $t) {
            foreach ($faellig as $p) {
                $dienst->anonymisieren($p, null, 'auto_anonymisiert');
            }
        }
        $z['Personen anonymisiert'] = $faellig->count();

        $belege = Beleg::whereNull('geloescht_am')->get()->filter(fn ($b) => $b->rechnungsdatum->copy()->endOfYear()->addYears($f['belege_aufbewahrung_jahre'])->isPast());
        if ($f['belege_automatisch_loeschen'] && ! $t) {
            foreach ($belege as $b) {
                Storage::disk('local')->delete($b->datei_pfad);
                $b->delete();
            }
            $z['Belege nach Fristablauf gelöscht'] = $belege->count();
        } else {
            $z['Belege nach Fristablauf (nur gemeldet)'] = $belege->count();
        }
        $z['Alte Datenschutzprotokolle'] = $loesche(DatenschutzProtokoll::where('created_at', '<', now()->subYears($f['datenschutzprotokoll_jahre'])));

        $z['Alte Rückmeldungen'] = $loesche(\App\Models\Feedback::whereIn('status', ['erledigt', 'abgelehnt', 'behoben_test'])->where('updated_at', '<', now()->subMonths(config('feedback.aufbewahrung_monate'))));

        $text = collect($z)->map(fn ($v, $k) => "$k: $v")->implode(', ');
        $this->info(($t ? '[Probelauf] ' : '').$text);
        if (! $t && array_sum(array_diff_key($z, ['Belege nach Fristablauf (nur gemeldet)' => 1])) > 0) {
            DatenschutzProtokoll::eintragen(null, null, 'wartung', $z);
            if ($an = $f['vorstand_benachrichtigung']) {
                try {
                    Mail::to($an)->send(new WartungsBericht($z));
                } catch (Throwable $e) {
                    report($e);
                }
            }
        }

        return self::SUCCESS;
    }
}

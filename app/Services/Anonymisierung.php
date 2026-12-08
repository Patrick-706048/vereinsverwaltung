<?php

namespace App\Services;

use App\Models\Beitrittsantrag;
use App\Models\DatenschutzProtokoll;
use App\Models\Kuendigung;
use App\Models\Nachweis;
use App\Models\Person;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class Anonymisierung
{
    /** Gründe, die eine Löschung gerade verhindern. */
    public function hindernisse(Person $p): array
    {
        $h = [];
        if ($p->anonymisiert_am) {
            $h[] = 'Die Person ist bereits anonymisiert.';
        }
        if ($p->ist_mitglied) {
            $h[] = 'Die Person ist noch Mitglied'.($p->austritt_zum ? ' (Austritt zum '.$p->austritt_zum->format('d.m.Y').')' : '').'.';
        }
        $bis = Nachweis::where('person_id', $p->id)->whereNotNull('unterzeichnet_am')->get()->map->aufbewahrungBis()->filter(fn ($d) => $d->isFuture())->sort()->last();
        if ($bis) {
            $h[] = 'Unterschriebene Nachweise müssen noch bis '.$bis->format('d.m.Y').' aufbewahrt werden.';
        }
        if ($p->email && Kuendigung::whereRaw('lower(email) = ?', [mb_strtolower($p->email)])->where('status', 'neu')->exists()) {
            $h[] = 'Es liegt eine offene Kündigung vor.';
        }

        return $h;
    }

    public function anonymisieren(Person $person, ?User $user, string $aktion = 'anonymisiert'): void
    {
        DB::transaction(function () use ($person, $user, $aktion) {
            foreach (Nachweis::where('person_id', $person->id)->get() as $n) {
                $this->dateienLoeschen($n);
            }
            Nachweis::where('person_id', $person->id)->delete();
            if ($person->email) {
                Beitrittsantrag::whereRaw('lower(email) = ?', [mb_strtolower($person->email)])->delete();
                Kuendigung::whereRaw('lower(email) = ?', [mb_strtolower($person->email)])->delete();
            }
            User::where('person_id', $person->id)->update(['person_id' => null]);
            $person->update(['name' => 'Gelöschte Person '.$person->id, 'email' => null, 'geburtsdatum' => null, 'sorgeberechtigte_email' => null, 'anonymisiert_am' => now(), 'gesperrt_am' => null]);
            DatenschutzProtokoll::eintragen($user, $person->id, $aktion);
        });
    }

    public function dateienLoeschen(Nachweis $n): void
    {
        foreach ([$n->unterschrift_pfad, $n->dokument_pfad] as $pfad) {
            if ($pfad) {
                Storage::disk('local')->delete($pfad);
            }
        }
    }

    /** Frühestes Datum, ab dem alle Aufbewahrungsfristen der Person abgelaufen sind. Null, wenn nichts mehr aufbewahrt werden muss. */
    public function loeschenFruehestens(Person $p): ?\Carbon\CarbonInterface
    {
        return Nachweis::where('person_id', $p->id)->whereNotNull('unterzeichnet_am')->get()->map->aufbewahrungBis()->filter(fn ($d) => $d->isFuture())->sort()->last();
    }

    /** Sperrt die Person (Einschränkung der Verarbeitung, Art. 18), wenn eine Löschung wegen Aufbewahrungspflichten noch nicht geht. */
    public function sperren(Person $person, ?User $user): void
    {
        $person->update(['gesperrt_am' => $person->gesperrt_am ?? now(), 'loeschantrag_am' => $person->loeschantrag_am ?? now()]);
        DatenschutzProtokoll::eintragen($user, $person->id, 'gesperrt', ['loeschen_fruehestens' => $this->loeschenFruehestens($person)?->toDateString()]);
    }

    /** Personen, die jetzt anonymisiert werden: gesperrte, deren Fristen enden, und inaktive Nichtmitglieder. */
    public function faellig()
    {
        $grenze = now()->subYears(config('datenschutz.person_inaktiv_jahre'));

        return Person::whereNull('anonymisiert_am')->where('ist_mitglied', false)->get()
            ->filter(fn (Person $p) => ($p->gesperrt_am !== null || $p->letzteAktivitaet()->lt($grenze)) && $this->hindernisse($p) === []);
    }
}

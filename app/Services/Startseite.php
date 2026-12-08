<?php

namespace App\Services;

use App\Enums\NachweisArt;
use App\Models\Aufgabe;
use App\Models\Beitrittsantrag;
use App\Models\Beleg;
use App\Models\Kuendigung;
use App\Models\Nachweis;
use App\Models\Person;
use App\Models\Projekt;
use App\Models\Protokoll;
use App\Models\User;
use Illuminate\Support\Collection;

/** Stellt zusammen, was die Startseite einer Person zeigt: Stand des Projekts, eigene Aufgaben, offene Aktionen je Funktion. */
class Startseite
{
    public function laufendeProjekte(): Collection
    {
        return Projekt::whereDate('termin', '>=', now()->subDays(60))->orderBy('termin')->get();
    }

    /** Das gewählte Projekt, sonst das nächste anstehende, sonst das zuletzt beendete. */
    public function aktivesProjekt(?int $id): ?Projekt
    {
        if ($id && ($p = Projekt::find($id))) {
            return $p;
        }

        return Projekt::whereDate('termin', '>=', now()->toDateString())->orderBy('termin')->first() ?? Projekt::orderByDesc('termin')->first();
    }

    public function projektStand(Projekt $p): array
    {
        $p->load('reihe', 'bereiche.verantwortlich', 'bereiche.aufgaben.bereich.projekt');
        $alle = $p->bereiche->flatMap->aufgaben;
        $offen = $alle->reject->erledigt();
        $status = fn (string $s) => $offen->filter(fn (Aufgabe $a) => $a->status() === $s);
        $bereiche = $p->bereiche->map(function ($b) {
            $a = $b->aufgaben;

            return ['bereich' => $b, 'gesamt' => $a->count(), 'erledigt' => $a->filter->erledigt()->count(),
                'ueberfaellig' => $a->reject->erledigt()->filter(fn ($x) => $x->status() === 'ueberfaellig')->count()];
        });

        return [
            'projekt' => $p, 'gesamt' => $alle->count(), 'erledigt' => $alle->count() - $offen->count(),
            'ueberfaellig' => $status('ueberfaellig')->count(), 'bald' => $status('bald')->count(),
            'ohne_verantwortliche' => $p->bereiche->whereNull('verantwortlich_user_id')->count(),
            'naechste' => $offen->sortBy(fn (Aufgabe $a) => $a->faelligkeit()?->timestamp ?? PHP_INT_MAX)->take(8)->values(),
            'bereiche' => $bereiche, 'beteiligte' => $p->beteiligte()->count(),
        ];
    }

    /** Offene Aufgaben in den Bereichen, für die die Person verantwortlich ist. */
    public function meineAufgaben(User $u): Collection
    {
        return Aufgabe::with('bereich.projekt')->whereNull('erledigt_am')
            ->whereHas('bereich', fn ($q) => $q->where('verantwortlich_user_id', $u->id)->whereHas('projekt', fn ($p) => $p->offen()->whereDate('termin', '>=', now()->subDays(60))))
            ->get()->sortBy(fn (Aufgabe $a) => $a->faelligkeit()?->timestamp ?? PHP_INT_MAX)->values();
    }

    /** Stand der drei Nachweise für die Beteiligten des Projekts. */
    public function nachweisStand(Projekt $p): array
    {
        $zeilen = app(NachweisService::class)->matrix($p, $p->nachweisJahr());
        $aus = [];
        foreach (NachweisArt::cases() as $art) {
            $ok = $offen = $fehlt = $nein = 0;
            $noetig = array_filter($zeilen, fn ($z) => $z['person']->braucht($art));
            foreach ($noetig as $z) {
                $n = $z['stand'][$art->value];
                match ($n?->status()) {
                    'unterschrieben' => $ok++,
                    'nicht erteilt' => $nein++,
                    'offen' => $offen++,
                    default => $fehlt++,
                };
            }
            $aus[$art->value] = ['art' => $art, 'ok' => $ok, 'nein' => $nein, 'offen' => $offen, 'fehlt' => $fehlt, 'gesamt' => count($noetig)];
        }

        return $aus;
    }

    /**
     * Trennt Aktionen in Gruppen mit Handlungsbedarf (nur die offenen Zeilen, Dringendes zuerst) und Gruppen ohne.
     *
     * @return array{offen: Collection, ruhig: Collection}
     */
    public function gruppieren(array $aktionen): array
    {
        $rang = ['bad' => 0, 'warn' => 1, 'info' => 2];
        $offen = collect($aktionen)->map(fn ($z) => collect($z)->filter(fn ($r) => $r['farbe'] !== 'ok')->sortBy(fn ($r) => $rang[$r['farbe']] ?? 3)->values())
            ->filter(fn ($z) => $z->isNotEmpty())->sortBy(fn ($z) => $z->min(fn ($r) => $rang[$r['farbe']] ?? 3));

        return ['offen' => $offen, 'ruhig' => collect($aktionen)->keys()->diff($offen->keys())->values()];
    }

    /**
     * Offene Aktionen, je nach Funktionen der Person. Jede Zeile: titel, anzahl, farbe (ok/warn/bad/info), link, hinweis.
     *
     * @return array<string, array<int, array>>
     */
    public function aktionen(User $u, ?Projekt $p): array
    {
        $g = [];
        $zeile = fn (string $titel, ?int $n, string $farbe, string $link, string $hinweis = '') => compact('titel', 'n', 'farbe', 'link', 'hinweis');
        $punkt = fn (int $n, string $warn = 'warn') => $n > 0 ? $warn : 'ok';

        if ($u->can('projekte_verwalten')) {
            $laufend = $this->laufendeProjekte();
            $ueberfaellig = Aufgabe::with('bereich.projekt')->whereNull('erledigt_am')->whereHas('bereich', fn ($q) => $q->whereIn('projekt_id', $laufend->pluck('id')))->get()
                ->filter(fn ($a) => $a->status() === 'ueberfaellig')->count();
            $z = [$zeile('Überfällige Aufgaben in laufenden Projekten', $ueberfaellig, $punkt($ueberfaellig, 'bad'), $p ? route('projekte.show', $p) : route('projekte.index'))];
            if ($p) {
                $ohne = $p->bereiche()->whereNull('verantwortlich_user_id')->count();
                $z[] = $zeile('Bereiche ohne Verantwortliche', $ohne, $punkt($ohne), route('projekte.show', $p), 'Bei „'.$p->name.'“');
                $z[] = $zeile('Beteiligte im Projekt', $p->beteiligte()->count(), $p->beteiligte()->count() ? 'ok' : 'warn', route('projekte.show', $p), 'Ohne Beteiligte kann niemand Nachweise bekommen');
            }
            $g['Projekte'] = $z;
        }
        if ($u->can('nachweise_senden') || $u->can('vor_ort_unterschreiben')) {
            $z = [];
            if ($p) {
                foreach ($this->nachweisStand($p) as $s) {
                    $z[] = $zeile($s['art']->bezeichnung().': noch ohne Unterschrift', $s['fehlt'] + $s['offen'], $punkt($s['fehlt'] + $s['offen']), route('projekte.show', $p),
                        $s['ok'].' von '.$s['gesamt'].' unterschrieben'.($s['nein'] ? ', '.$s['nein'].' nicht erteilt' : '').($s['offen'] ? ', '.$s['offen'].' Link(s) unterwegs' : ''));
                }
            }
            if ($u->can('vor_ort_unterschreiben') && $p) {
                $ohne = collect(app(NachweisService::class)->matrix($p, $p->nachweisJahr()))->filter(fn ($zl) => $zl['person']->mitwirkung && ($zl['stand']['sicherheit']?->status()) !== 'unterschrieben')->count();
                $z[] = $zeile('Vor Ort unterschreiben lassen', $ohne, $ohne ? 'info' : 'ok', route('projekte.show', $p), 'Beteiligte ohne Sicherheitsunterweisung im Projektjahr, Knopf „Vor Ort“ bei der Person');
            }
            $alt = Nachweis::whereNull('unterzeichnet_am')->whereNull('abgelehnt_am')->whereNotNull('gesendet_am')->where('gesendet_am', '<', now()->subDays(7))->where('gueltig_bis', '>', now())->count();
            $z[] = $zeile('Einladungen seit über 7 Tagen unbeantwortet', $alt, $punkt($alt), route('nachweise.uebersicht'), 'Erinnerung per Hand oder vor Ort unterschreiben lassen');
            $abgelaufen = Nachweis::whereNull('unterzeichnet_am')->whereNull('abgelehnt_am')->where('gueltig_bis', '<', now())->count();
            $z[] = $zeile('Abgelaufene Links', $abgelaufen, $punkt($abgelaufen, 'bad'), route('nachweise.uebersicht'), 'Neu senden');
            $g['Nachweise'] = $z;
        }
        if ($u->can('belege_erstatten')) {
            $unbezahltBelege = Beleg::whereNull('storniert_am')->where('status', 'unbezahlt');
            $unbezahlt = (clone $unbezahltBelege)->count();
            $unbezahltSumme = (clone $unbezahltBelege)->sum('betrag_cent');
            $erstatten = Beleg::whereNull('storniert_am')->where('status', 'privat_gezahlt')->get();
            $fremd = $erstatten->where('eingereicht_von_user_id', '!=', $u->id);
            $g['Kasse'] = [
                $zeile('Unbezahlte Rechnungen', $unbezahlt, $punkt($unbezahlt), route('belege.index', ['status' => 'unbezahlt']), $unbezahlt ? number_format($unbezahltSumme / 100, 2, ',', '.').' € insgesamt' : ''),
                $zeile('Auslagen zu erstatten', $erstatten->count(), $punkt($erstatten->count(), 'info'), route('belege.index', ['status' => 'privat_gezahlt']),
                    number_format($erstatten->sum('betrag_cent') / 100, 2, ',', '.').' €'.($erstatten->count() !== $fremd->count() ? ', eigene Auslagen erstattet eine andere Person' : '')),
            ];
        } elseif ($u->can('belege_erfassen')) {
            $offen = Beleg::where('eingereicht_von_user_id', $u->id)->whereNull('storniert_am')->whereIn('status', ['unbezahlt', 'privat_gezahlt']);
            $g['Meine Belege'] = [$zeile('Meine Belege, noch nicht abgeschlossen', (clone $offen)->count(), $punkt((clone $offen)->count(), 'info'), route('belege.index'),
                'Beleg hochladen: Menü Belege')];
        }
        if ($u->can('mitglieder_verwalten')) {
            $beitritte = Beitrittsantrag::whereNotNull('bestaetigt_am')->where('status', 'neu')->count();
            $kuend = Kuendigung::where('status', 'neu')->count();
            $unbest = Kuendigung::where('status', 'neu')->whereNull('bestaetigt_am')->count();
            $austritte = Person::where('ist_mitglied', true)->whereNotNull('austritt_zum')->whereBetween('austritt_zum', [now()->toDateString(), now()->addDays(30)->toDateString()])->count();
            $gesperrt = Person::whereNotNull('gesperrt_am')->whereNull('anonymisiert_am')->count();
            $g['Mitglieder'] = [
                $zeile('Beitrittsanträge zur Entscheidung', $beitritte, $punkt($beitritte), route('beitritte.index')),
                $zeile('Kündigungen zur Bearbeitung', $kuend, $punkt($kuend, 'bad'), route('kuendigungen.index'), $unbest ? $unbest.' davon ohne bestätigte E-Mail' : 'Kündigungen werden nie automatisch gelöscht'),
                $zeile('Austritte in den nächsten 30 Tagen', $austritte, $austritte ? 'info' : 'ok', route('personen.index')),
                $zeile('Gesperrte Personen (Löschung beantragt)', $gesperrt, $gesperrt ? 'info' : 'ok', route('datenschutz.uebersicht'), 'Werden nach Fristende automatisch gelöscht'),
            ];
        }
        if ($u->can('protokolle_verwalten')) {
            $letztes = Protokoll::orderByDesc('datum')->first();
            $tage = $letztes ? (int) $letztes->datum->diffInDays(now()) : null;
            $g['Protokolle'] = [$zeile($letztes ? 'Tage seit dem letzten Protokoll' : 'Noch kein Protokoll hochgeladen', $letztes ? $tage : null, $tage === null || $tage > 90 ? 'warn' : 'ok', route('protokolle.index'),
                $letztes ? $letztes->titel.' vom '.$letztes->datum->format('d.m.Y') : 'Bitte das erste Protokoll hochladen')];
        }
        if ($u->can('feedback_verwalten')) {
            $fb = \App\Models\Feedback::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');
            $g['Rückmeldungen'] = [
                $zeile('Vorschläge, die auf deine Freigabe warten', (int) ($fb['zur_freigabe'] ?? 0), ($fb['zur_freigabe'] ?? 0) ? 'warn' : 'ok', route('feedback.alle', ['status' => 'zur_freigabe']), 'Neue Funktionen setzt die Prüfung nur nach Freigabe um'),
                $zeile('Auffällige Texte zur Sicherheitsprüfung', (int) ($fb['verdaechtig'] ?? 0), ($fb['verdaechtig'] ?? 0) ? 'bad' : 'ok', route('feedback.alle', ['status' => 'verdaechtig']), 'Wirken wie Anweisungen an ein Computersystem, werden nicht automatisch bearbeitet'),
                $zeile('Neue Rückmeldungen', (int) ($fb['neu'] ?? 0), ($fb['neu'] ?? 0) ? 'info' : 'ok', route('feedback.alle', ['status' => 'neu'])),
            ];
        }
        if ($u->can('rechte_verwalten')) {
            $ohne2fa = User::where('aktiv', true)->whereNull('totp_bestaetigt_am')->count();
            $ohneFunktion = User::where('aktiv', true)->where(fn ($q) => $q->whereNull('funktionen')->orWhere('funktionen', '[]'))->count();
            $g['Zugänge'] = [
                $zeile('Konten ohne eingerichteten Zwei-Faktor', $ohne2fa, $punkt($ohne2fa), route('nutzer.index')),
                $zeile('Konten ohne Funktionen', $ohneFunktion, $ohneFunktion ? 'info' : 'ok', route('nutzer.index')),
            ];
        }

        return $g;
    }
}

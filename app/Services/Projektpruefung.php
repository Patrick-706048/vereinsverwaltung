<?php

namespace App\Services;

use App\Enums\NachweisArt;
use App\Models\Beleg;
use App\Models\Projekt;

/** Prüfliste vor dem Projektabschluss. „muss“ verlangt beim Abschluss eine Begründung, sonst ist es ein Hinweis. */
class Projektpruefung
{
    public function __construct(private NachweisService $nachweise)
    {
    }

    /** @return array<int, array{key: string, titel: string, muss: bool, offen: array<int, string>}> */
    public function punkte(Projekt $p): array
    {
        $matrix = $this->nachweise->matrix($p, $p->nachweisJahr());
        $punkte = [];
        $neu = function (string $key, string $titel, bool $muss, array $offen) use (&$punkte) {
            $punkte[] = compact('key', 'titel', 'muss', 'offen');
        };
        foreach (NachweisArt::cases() as $art) {
            $offen = [];
            foreach ($matrix as $z) {
                $status = $z['stand'][$art->value]?->status();
                // Bei der freiwilligen Fotoerlaubnis ist auch ein Nein oder ein Widerruf eine Klärung
                $geklaert = $art === NachweisArt::Foto ? ['unterschrieben', 'nicht erteilt', 'widerrufen'] : ['unterschrieben'];
                if ($z['person']->braucht($art) && ! in_array($status, $geklaert, true)) {
                    $offen[] = $z['person']->name;
                }
            }
            $neu($art->value, $art->bezeichnung().($art === NachweisArt::Foto ? ' geklärt' : ' '.$p->nachweisJahr().' unterschrieben'), true, $offen);
        }
        $ohneEltern = [];
        $ohneDatum = [];
        foreach ($matrix as $z) {
            if (! $z['person']->geburtsdatum) {
                $ohneDatum[] = $z['person']->name;
            }
            foreach ($z['stand'] as $art => $n) {
                if ($n?->unterzeichnet_am && $z['person']->minderjaehrig() && ! $n->sorgeberechtigt) {
                    $ohneEltern[] = $z['person']->name.' ('.NachweisArt::from($art)->bezeichnung().')';
                }
            }
        }
        $neu('minderjaehrige', 'Minderjährige: von Sorgeberechtigten unterschrieben', true, $ohneEltern);
        $belege = Beleg::where('projekt_id', $p->id)->whereNull('storniert_am')->whereIn('status', ['unbezahlt', 'privat_gezahlt'])->get();
        $neu('belege', 'Belege bezahlt und Auslagen erstattet', true, $belege->map(fn ($b) => $b->titel.' ('.$b->betrag().', '.$b->statusEnum()->bezeichnung().')')->all());
        $neu('aufgaben', 'Aufgaben erledigt', false, $p->bereiche()->with('aufgaben')->get()->flatMap->aufgaben->reject->erledigt()->pluck('titel')->values()->all());
        $neu('medien', 'Fotos und Videos als Link hinterlegt', false, $p->anhaenge()->where('art', 'link')->exists() ? [] : ['Noch kein Link zu Fotos oder Videos']);
        $neu('geburtsdatum', 'Geburtsdatum erfasst (sonst werden Minderjährige nicht erkannt)', false, $ohneDatum);
        $stamm = array_values(array_filter([
            $p->tageBisTermin() > 0 ? 'Der Termin liegt noch in der Zukunft' : null,
            $p->leitung_user_id ? null : 'Keine Projektleitung eingetragen',
            $matrix ? null : 'Keine Beteiligten eingetragen',
        ]));
        $neu('stammdaten', 'Termin, Leitung und Beteiligte', false, $stamm);

        return $punkte;
    }
}

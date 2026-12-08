<?php

namespace App\Models;

use App\Enums\NachweisArt;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Person extends Model
{
    protected $table = 'personen';

    protected $fillable = ['name', 'email', 'ist_mitglied', 'geburtsdatum', 'sorgeberechtigte_email', 'sorgeberechtigte_name', 'austritt_zum', 'anonymisiert_am', 'loeschantrag_am', 'gesperrt_am', 'mitwirkung', 'bewirtung'];

    protected $attributes = ['mitwirkung' => true, 'bewirtung' => false];

    protected function casts(): array
    {
        return ['ist_mitglied' => 'boolean', 'mitwirkung' => 'boolean', 'bewirtung' => 'boolean', 'geburtsdatum' => 'date', 'austritt_zum' => 'date', 'anonymisiert_am' => 'datetime', 'loeschantrag_am' => 'datetime', 'gesperrt_am' => 'datetime'];
    }

    /** Sicherheit nur bei Mitwirkung, Hygiene nur bei Bewirtung. Die Fotoerlaubnis betrifft alle. */
    public function braucht(NachweisArt $art): bool
    {
        return match ($art) {
            NachweisArt::Sicherheit => $this->mitwirkung,
            NachweisArt::Hygiene => $this->bewirtung,
            NachweisArt::Foto => true,
        };
    }

    public function minderjaehrig(): bool
    {
        return $this->geburtsdatum !== null && $this->geburtsdatum->age < 18;
    }

    /** Personen, die noch mit einem Login verknüpft werden können. */
    public static function verknuepfbar(): \Illuminate\Database\Eloquent\Builder
    {
        return static::whereNull('anonymisiert_am')->whereNull('gesperrt_am')
            ->whereNotIn('id', User::whereNotNull('person_id')->select('person_id'));
    }

    public function projekte(): BelongsToMany
    {
        return $this->belongsToMany(Projekt::class, 'projekt_person');
    }

    /** Letzte bekannte Aktivität: Austritt, letztes Projekt, letzte Unterschrift oder Anlage. */
    public function letzteAktivitaet(): \Carbon\CarbonInterface
    {
        $daten = [$this->created_at];
        if ($this->austritt_zum) {
            $daten[] = $this->austritt_zum;
        }
        if ($termin = $this->projekte()->max('termin')) {
            $daten[] = \Illuminate\Support\Carbon::parse($termin);
        }
        if ($u = Nachweis::where('person_id', $this->id)->max('unterzeichnet_am')) {
            $daten[] = \Illuminate\Support\Carbon::parse($u);
        }

        return collect($daten)->filter()->sort()->last();
    }

    public function mitgliedsart(): ?string
    {
        if (! $this->geburtsdatum) {
            return null;
        }

        return $this->geburtsdatum->age <= config('verein.jugendlich_bis') ? 'jugendlich' : 'ordentlich';
    }

    /** Wohin Mails zu Erklärungen gehen: bei Minderjährigen an die Sorgeberechtigten. */
    public function empfaenger(): ?string
    {
        if ($this->gesperrt_am) {
            return null; // gesperrte Personen werden nicht mehr angeschrieben
        }
        return $this->minderjaehrig() ? $this->sorgeberechtigte_email : $this->email;
    }

    /** Setzt alle Personen, deren Austrittsdatum erreicht ist, auf Nicht-Mitglied. */
    public static function austritteAnwenden(): int
    {
        return static::where('ist_mitglied', true)->whereNotNull('austritt_zum')->whereDate('austritt_zum', '<=', now())->update(['ist_mitglied' => false]);
    }
}

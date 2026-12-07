<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Kuendigung extends Model
{
    protected $table = 'kuendigungen';

    protected $fillable = ['name', 'email', 'grund', 'wunschdatum', 'token_hash', 'bestaetigt_am', 'status', 'person_id', 'austritt_zum', 'bearbeitet_von_user_id', 'bearbeitet_am'];

    protected $hidden = ['token_hash'];

    protected function casts(): array
    {
        return ['wunschdatum' => 'date', 'austritt_zum' => 'date', 'bestaetigt_am' => 'datetime', 'bearbeitet_am' => 'datetime'];
    }

    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    /** Frühester Austritt nach Satzung: Frist ab Eingang, optional nur zum Quartalsende (§6). */
    public function fruehesterAustritt(): \Carbon\CarbonImmutable
    {
        $eingang = \Carbon\CarbonImmutable::instance($this->bestaetigt_am ?? $this->created_at ?? now())->startOfDay();
        $ziel = $eingang->addMonthsNoOverflow(config('verein.kuendigung_frist_monate'));

        return config('verein.austritt_nur_zum_quartalsende') ? $ziel->endOfQuarter()->startOfDay() : $ziel;
    }

    /** Vorschlag für den Vorstand: der Wunschtermin, wenn er die Satzung einhält, sonst der früheste mögliche. */
    public function vorschlagAustritt(): \Carbon\CarbonImmutable
    {
        $frueh = $this->fruehesterAustritt();
        if ($this->wunschdatum) {
            $w = \Carbon\CarbonImmutable::instance($this->wunschdatum)->startOfDay();
            $quartal = ! config('verein.austritt_nur_zum_quartalsende') || $w->equalTo($w->endOfQuarter()->startOfDay());
            if ($w->gte($frueh) && $quartal) {
                return $w;
            }
        }

        return $frueh;
    }

    /** Mögliche Treffer in der Personenliste: gleiche E-Mail (auch Sorgeberechtigte) oder gleicher Name. */
    public function vorschlaege()
    {
        return Person::where(fn ($q) => $q->whereRaw('lower(email) = ?', [mb_strtolower($this->email)])
            ->orWhereRaw('lower(sorgeberechtigte_email) = ?', [mb_strtolower($this->email)])
            ->orWhereRaw('lower(name) = ?', [mb_strtolower($this->name)]))->orderBy('name')->get();
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Beitrittsantrag extends Model
{
    protected $table = 'beitrittsantraege';

    protected $fillable = ['name', 'email', 'strasse', 'plz', 'ort', 'geburtsdatum', 'sorgeberechtigte_name', 'sorgeberechtigte_email', 'bemerkung',
        'token_hash', 'datenschutz_gelesen_am', 'bestaetigt_am', 'status', 'bearbeitet_von_user_id', 'bearbeitet_am'];

    protected $hidden = ['token_hash'];

    protected function casts(): array
    {
        return ['geburtsdatum' => 'date', 'datenschutz_gelesen_am' => 'datetime', 'bestaetigt_am' => 'datetime', 'bearbeitet_am' => 'datetime'];
    }

    /** Nach Satzung §4: jugendlich von 7 bis 15, ordentlich ab 16. */
    public function mitgliedsart(): string
    {
        return $this->geburtsdatum->age <= config('verein.jugendlich_bis') ? 'jugendlich' : 'ordentlich';
    }

    public function minderjaehrig(): bool
    {
        return $this->geburtsdatum->age < 18;
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Projekt extends Model
{
    protected $table = 'projekte';

    protected $fillable = ['projektreihe_id', 'name', 'termin', 'beschreibung', 'leitung_user_id'];

    protected function casts(): array
    {
        return ['termin' => 'date'];
    }

    public function reihe(): BelongsTo
    {
        return $this->belongsTo(Projektreihe::class, 'projektreihe_id');
    }

    public function leitung(): BelongsTo
    {
        return $this->belongsTo(User::class, 'leitung_user_id');
    }

    public function bereiche(): HasMany
    {
        return $this->hasMany(Bereich::class);
    }

    public function beteiligte(): BelongsToMany
    {
        return $this->belongsToMany(Person::class, 'projekt_person');
    }

    public function anhaenge(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ProjektAnhang::class)->orderBy('id');
    }

    public function abschluesse(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ProjektAbschluss::class);
    }

    public function abgeschlossen(): bool
    {
        return $this->abschluesse()->whereNull('wieder_geoeffnet_am')->exists();
    }

    public function scopeOffen($q)
    {
        return $q->whereDoesntHave('abschluesse', fn ($a) => $a->whereNull('wieder_geoeffnet_am'));
    }

    /** Jahresnachweise (Sicherheit, Hygiene) zählen für das Jahr des Projekttermins. */
    public function nachweisJahr(): int
    {
        return (int) ($this->termin?->year ?? now()->year);
    }

    /** Tage bis zum Termin, negativ nach dem Termin. */
    public function tageBisTermin(): int
    {
        return (int) now()->startOfDay()->diffInDays($this->termin->startOfDay(), false);
    }
}

<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\Funktion;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'funktionen', 'aktiv', 'muss_passwort_aendern', 'person_id', 'ansicht'])]
#[Hidden(['password', 'remember_token', 'totp_secret', 'totp_wiederherstellung'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'funktionen' => 'array',
            'aktiv' => 'boolean',
            'muss_passwort_aendern' => 'boolean',
            'totp_secret' => 'encrypted',
            'totp_bestaetigt_am' => 'datetime',
            'totp_wiederherstellung' => 'encrypted:array',
        ];
    }

    /** Aufgeräumte Ansicht ist die Voreinstellung; „erweitert“ zeigt alles direkt. */
    public function kompakt(): bool
    {
        return ($this->ansicht ?? 'aufgeraeumt') !== 'erweitert';
    }

    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    public function darf(Funktion $funktion): bool
    {
        return in_array($funktion->value, $this->funktionen ?? [], true);
    }

    /** Projektleitung: gilt nur für das jeweilige Projekt und ersetzt dort die allgemeinen Funktionen. */
    public function leitet(?int $projektId): bool
    {
        return $projektId !== null && Projekt::whereKey($projektId)->where('leitung_user_id', $this->id)->exists();
    }

    /** @return array<int, int> */
    public function geleiteteProjektIds(): array
    {
        return Projekt::where('leitung_user_id', $this->id)->pluck('id')->all();
    }

    /** Leitet die Person ein Projekt, an dem diese Person beteiligt ist? */
    public function leitetProjektMit(int $personId): ?Projekt
    {
        return Projekt::where('leitung_user_id', $this->id)->whereHas('beteiligte', fn ($q) => $q->whereKey($personId))->orderByDesc('termin')->first();
    }

    /** Mindestens eine Person muss die Rechte verwalten können: letzte Person nicht abwählen. */
    public static function letzteRechteverwaltung(self $user): bool
    {
        return $user->darf(Funktion::RechteVerwalten)
            && static::whereJsonContains('funktionen', Funktion::RechteVerwalten->value)->count() <= 1;
    }
}

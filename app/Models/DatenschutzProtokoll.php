<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DatenschutzProtokoll extends Model
{
    protected $table = 'datenschutz_protokoll';

    public $timestamps = false;

    protected $fillable = ['user_id', 'person_id', 'aktion', 'details'];

    protected function casts(): array
    {
        return ['details' => 'array', 'created_at' => 'datetime'];
    }

    public static function eintragen(?User $user, ?int $personId, string $aktion, array $details = []): void
    {
        static::create(['user_id' => $user?->id, 'person_id' => $personId, 'aktion' => $aktion, 'details' => $details ?: null]);
    }
}

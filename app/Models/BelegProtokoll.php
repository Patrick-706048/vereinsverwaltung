<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BelegProtokoll extends Model
{
    protected $table = 'beleg_protokoll';

    public $timestamps = false;

    protected $fillable = ['beleg_id', 'user_id', 'aktion', 'details'];

    protected function casts(): array
    {
        return ['details' => 'array', 'created_at' => 'datetime'];
    }

    /** Verlaufszeile in Alltagssprache statt Rohdaten. */
    public function beschreibung(): string
    {
        $d = $this->details ?? [];
        $status = fn ($s) => \App\Enums\BelegStatus::tryFrom((string) $s)?->bezeichnung() ?? (string) $s;

        return match ($this->aktion) {
            'hochgeladen' => 'Beleg hochgeladen ('.$status($d['status'] ?? '').(! empty($d['e_rechnung']) ? ', E-Rechnung' : '').(! empty($d['mit_lesekopie']) ? ', mit lesbarer Kopie' : '').')',
            'status' => 'Status geändert von „'.$status($d['von'] ?? '').'“ auf „'.$status($d['nach'] ?? '').'“',
            'storniert' => 'Beleg storniert. Grund: '.($d['grund'] ?? ''),
            default => $this->aktion,
        };
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

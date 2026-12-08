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
            'geaendert' => 'Angaben geändert. Vorher: '.collect($d['vorher'] ?? [])->map(fn ($v, $k) => match ($k) {
                'titel' => 'Zweck „'.$v.'“', 'lieferant' => 'Lieferant „'.($v ?: '–').'“', 'betrag_cent' => 'Betrag '.number_format($v / 100, 2, ',', '.').' €',
                'rechnungsdatum' => 'Datum '.\Illuminate\Support\Carbon::parse($v)->format('d.m.Y'), 'projekt_id' => 'Projekt '.(Projekt::find($v)?->name ?? '–'), default => $k,
            })->implode(', '),
            'storniert' => 'Beleg storniert. Grund: '.($d['grund'] ?? ''),
            default => $this->aktion,
        };
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

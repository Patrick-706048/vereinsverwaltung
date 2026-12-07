<?php

namespace App\Models;

use App\Enums\BelegStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Beleg extends Model
{
    protected $table = 'belege';

    protected $fillable = ['titel', 'lieferant', 'rechnungsnummer', 'iban', 'betrag_cent', 'rechnungsdatum', 'faelligkeit', 'status', 'eingereicht_von_user_id',
        'projekt_id', 'datei_pfad', 'datei_name', 'datei_mime', 'datei_sha256', 'e_rechnung', 'lesekopie_pfad', 'lesekopie_name', 'lesekopie_mime', 'lesekopie_sha256', 'rechnungsdetails', 'bezahlt_am', 'erstattet_am', 'erstattet_von_user_id', 'storniert_am', 'storno_grund'];

    protected function casts(): array
    {
        return ['rechnungsdatum' => 'date', 'faelligkeit' => 'date', 'bezahlt_am' => 'datetime', 'erstattet_am' => 'datetime', 'storniert_am' => 'datetime',
            'e_rechnung' => 'boolean', 'betrag_cent' => 'integer', 'rechnungsdetails' => 'array'];
    }

    public function statusEnum(): BelegStatus
    {
        return BelegStatus::from($this->status);
    }

    public function einreicher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'eingereicht_von_user_id');
    }

    public function projekt(): BelongsTo
    {
        return $this->belongsTo(Projekt::class);
    }

    public function protokoll(): HasMany
    {
        return $this->hasMany(BelegProtokoll::class)->orderBy('id');
    }

    public function betrag(): string
    {
        return number_format($this->betrag_cent / 100, 2, ',', '.').' €';
    }
}

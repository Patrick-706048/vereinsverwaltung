<?php

namespace App\Models;

use App\Enums\NachweisArt;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Nachweis extends Model
{
    protected $table = 'nachweise';

    protected $fillable = ['art', 'person_id', 'projekt_id', 'jahr', 'text_id', 'token_hash', 'gesendet_am', 'gueltig_bis', 'unterzeichnet_am',
        'unterzeichner_name', 'sorgeberechtigt', 'zustimmung_oeffentlich', 'weg', 'erfasst_von_user_id', 'unterschrift_pfad', 'dokument_pfad', 'widerrufen_am', 'abgelehnt_am', 'text_gerendert', 'hinweise_gerendert', 'zusatzfrage_gerendert'];

    protected $hidden = ['token_hash'];

    protected function casts(): array
    {
        return ['gesendet_am' => 'datetime', 'gueltig_bis' => 'datetime', 'unterzeichnet_am' => 'datetime', 'widerrufen_am' => 'datetime', 'abgelehnt_am' => 'datetime',
            'sorgeberechtigt' => 'boolean', 'zustimmung_oeffentlich' => 'boolean'];
    }

    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    public function projekt(): BelongsTo
    {
        return $this->belongsTo(Projekt::class);
    }

    public function text(): BelongsTo
    {
        return $this->belongsTo(NachweisText::class, 'text_id');
    }

    public function artEnum(): NachweisArt
    {
        return NachweisArt::from($this->art);
    }

    /** Bis wann der Nachweis nach den Fristen aufbewahrt werden muss. Null, wenn nicht unterschrieben. */
    public function aufbewahrungBis(): ?\Carbon\CarbonInterface
    {
        if (! $this->unterzeichnet_am) {
            return null;
        }
        if ($this->widerrufen_am) {
            return $this->widerrufen_am->copy()->addYears(config('datenschutz.widerrufene_nachweise_jahre'));
        }

        return $this->unterzeichnet_am->copy()->addYears(config('datenschutz.nachweise_fristen.'.$this->art, 3));
    }

    /** unterschrieben, widerrufen, nicht erteilt, offen, abgelaufen */
    public function status(): string
    {
        if ($this->widerrufen_am) {
            return 'widerrufen';
        }
        if ($this->unterzeichnet_am) {
            return 'unterschrieben';
        }
        if ($this->abgelehnt_am) {
            return 'nicht erteilt';
        }

        return $this->gueltig_bis && $this->gueltig_bis->isPast() ? 'abgelaufen' : 'offen';
    }
}

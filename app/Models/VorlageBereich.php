<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VorlageBereich extends Model
{
    protected $table = 'vorlage_bereiche';

    protected $fillable = ['projektreihe_id', 'name'];

    public function aufgaben(): HasMany
    {
        return $this->hasMany(VorlageAufgabe::class)->orderByDesc('tage_vor_termin');
    }
}

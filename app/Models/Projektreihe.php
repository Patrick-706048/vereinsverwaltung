<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Projektreihe extends Model
{
    protected $table = 'projektreihen';

    protected $fillable = ['name'];

    public function projekte(): HasMany
    {
        return $this->hasMany(Projekt::class)->orderByDesc('termin');
    }

    public function vorlageBereiche(): HasMany
    {
        return $this->hasMany(VorlageBereich::class)->with('aufgaben')->orderBy('id');
    }
}

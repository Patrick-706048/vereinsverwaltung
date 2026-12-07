<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VorlageAufgabe extends Model
{
    protected $table = 'vorlage_aufgaben';

    protected $fillable = ['vorlage_bereich_id', 'titel', 'tage_vor_termin'];
}

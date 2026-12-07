<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Bereich extends Model
{
    protected $table = 'bereiche';

    protected $fillable = ['projekt_id', 'name', 'verantwortlich_user_id'];

    public function projekt(): BelongsTo
    {
        return $this->belongsTo(Projekt::class);
    }

    public function verantwortlich(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verantwortlich_user_id');
    }

    public function aufgaben(): HasMany
    {
        return $this->hasMany(Aufgabe::class)->orderByDesc('tage_vor_termin');
    }
}

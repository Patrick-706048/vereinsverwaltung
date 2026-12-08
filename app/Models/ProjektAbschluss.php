<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjektAbschluss extends Model
{
    protected $table = 'projekt_abschluesse';

    protected $fillable = ['projekt_id', 'user_id', 'bericht_pfad', 'bericht_sha256', 'wieder_geoeffnet_am', 'wieder_geoeffnet_von_user_id', 'wieder_geoeffnet_grund'];

    protected function casts(): array
    {
        return ['wieder_geoeffnet_am' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

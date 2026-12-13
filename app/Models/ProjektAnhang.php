<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProjektAnhang extends Model
{
    use SoftDeletes;

    protected $table = 'projekt_anhaenge';

    protected $fillable = ['projekt_id', 'art', 'titel', 'url', 'datei_pfad', 'datei_name', 'datei_sha256', 'hinzugefuegt_von_user_id'];

    public function projekt(): BelongsTo
    {
        return $this->belongsTo(Projekt::class);
    }

    public function hinzugefuegtVon(): BelongsTo
    {
        return $this->belongsTo(User::class, 'hinzugefuegt_von_user_id');
    }

    /** Anzeigename der Zieladresse, ohne den ganzen Link zu zeigen. */
    public function host(): string
    {
        return (string) parse_url((string) $this->url, PHP_URL_HOST);
    }
}

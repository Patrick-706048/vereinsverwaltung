<?php

namespace App\Models;

use App\Enums\NachweisArt;
use Illuminate\Database\Eloquent\Model;

class NachweisText extends Model
{
    protected $table = 'nachweis_texte';

    protected $fillable = ['art', 'version', 'titel', 'text', 'anhang_pfad', 'anhang_name', 'erstellt_von_user_id', 'hinweise', 'zusatzfrage'];

    public static function aktuell(NachweisArt $art): ?self
    {
        return static::where('art', $art->value)->orderByDesc('version')->first();
    }
}

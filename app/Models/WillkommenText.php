<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WillkommenText extends Model
{
    protected $table = 'willkommen_texte';

    protected $fillable = ['version', 'titel', 'text', 'erstellt_von_user_id'];

    public static function aktuell(): ?self
    {
        return static::orderByDesc('version')->first();
    }
}

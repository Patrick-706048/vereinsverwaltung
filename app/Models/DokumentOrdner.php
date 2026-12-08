<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DokumentOrdner extends Model
{
    protected $table = 'dokument_ordner';

    protected $fillable = ['name'];
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Protokoll extends Model
{
    use SoftDeletes;

    protected $table = 'protokolle';

    protected $fillable = ['titel', 'art', 'datum', 'datei_pfad', 'datei_name', 'datei_sha256', 'hochgeladen_von_user_id', 'ordner_id'];

    protected function casts(): array
    {
        return ['datum' => 'date'];
    }

    /** Arten, die als Sitzungsprotokoll zählen; alles andere liegt unter „Dokumente“. */
    public const SITZUNGEN = ['vorstand', 'mitgliederversammlung'];

    public const ARTEN = ['vorstand' => 'Vorstandssitzung', 'mitgliederversammlung' => 'Mitgliederversammlung', 'sonstige' => 'Sonstiges'];
}

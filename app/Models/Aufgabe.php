<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Aufgabe extends Model
{
    protected $table = 'aufgaben';

    protected $fillable = ['bereich_id', 'titel', 'tage_vor_termin', 'erledigt_am'];

    protected function casts(): array
    {
        return ['erledigt_am' => 'datetime', 'tage_vor_termin' => 'integer'];
    }

    public function bereich(): BelongsTo
    {
        return $this->belongsTo(Bereich::class);
    }

    /** Fälligkeit ergibt sich immer aus dem Projekttermin; ohne Abstand keine Fälligkeit. */
    public function faelligkeit(): ?CarbonImmutable
    {
        if ($this->tage_vor_termin === null) {
            return null;
        }

        return CarbonImmutable::instance($this->bereich->projekt->termin)->subDays($this->tage_vor_termin)->startOfDay();
    }

    public function erledigt(): bool
    {
        return $this->erledigt_am !== null;
    }

    /** offen, bald (innerhalb von 7 Tagen), ueberfaellig, erledigt */
    public function status(): string
    {
        if ($this->erledigt()) {
            return 'erledigt';
        }
        $f = $this->faelligkeit();
        if ($f === null) {
            return 'offen';
        }
        $tage = (int) now()->startOfDay()->diffInDays($f, false);

        return $tage < 0 ? 'ueberfaellig' : ($tage <= 7 ? 'bald' : 'offen');
    }
}

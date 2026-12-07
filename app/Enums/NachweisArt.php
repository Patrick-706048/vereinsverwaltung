<?php

namespace App\Enums;

enum NachweisArt: string
{
    case Sicherheit = 'sicherheit';
    case Foto = 'foto';
    case Hygiene = 'hygiene';

    public function bezeichnung(): string
    {
        return match ($this) {
            self::Sicherheit => 'Sicherheitsunterweisung',
            self::Foto => 'Foto- und Videoerlaubnis',
            self::Hygiene => 'Hygienebelehrung',
        };
    }

    /** Foto gilt je Projekt, die anderen je Kalenderjahr. */
    public function jeProjekt(): bool
    {
        return $this === self::Foto;
    }

    /** Foto und Hygiene: unterschriebenes Dokument als Kopie per Mail. Sicherheit: nur Bestätigung. */
    public function kopieAnPerson(): bool
    {
        return $this !== self::Sicherheit;
    }

    public function mitAnhang(): bool
    {
        return $this === self::Sicherheit;
    }
}

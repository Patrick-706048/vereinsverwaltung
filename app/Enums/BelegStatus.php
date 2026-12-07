<?php

namespace App\Enums;

enum BelegStatus: string
{
    case Unbezahlt = 'unbezahlt';
    case VomVereinBezahlt = 'vom_verein_bezahlt';
    case PrivatGezahlt = 'privat_gezahlt';
    case Erstattet = 'erstattet';

    public function bezeichnung(): string
    {
        return match ($this) {
            self::Unbezahlt => 'unbezahlt',
            self::VomVereinBezahlt => 'vom Verein bezahlt',
            self::PrivatGezahlt => 'privat gezahlt',
            self::Erstattet => 'erstattet',
        };
    }

    public function farbe(): string
    {
        return match ($this) {
            self::Unbezahlt => 'warn',
            self::PrivatGezahlt => 'info',
            default => 'ok',
        };
    }
}

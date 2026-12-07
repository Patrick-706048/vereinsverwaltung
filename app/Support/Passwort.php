<?php

namespace App\Support;

class Passwort
{
    /** Ohne verwechselbare Zeichen (l/1/i, o/0, y/z). */
    public static function erzeugen(int $laenge = 12): string
    {
        $zeichen = 'abcdefghjkmnpqrstuvwx23456789';
        $max = strlen($zeichen) - 1;
        $aus = '';
        for ($i = 0; $i < $laenge; $i++) {
            $aus .= $zeichen[random_int(0, $max)];
        }

        return $aus;
    }
}

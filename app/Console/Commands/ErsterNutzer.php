<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\Passwort;
use Illuminate\Console\Command;

class ErsterNutzer extends Command
{
    protected $signature = 'verwaltung:erster-nutzer {name : Anzeigename} {email : E-Mail-Adresse} {--rolle=vorstand2 : Vorlage aus config/rollen.php} {--noch-einer : auch anlegen, wenn schon Nutzer existieren}';

    protected $description = 'Legt den ersten Nutzer mit Einmalpasswort an (Passwortwechsel und Zwei-Faktor beim ersten Login).';

    public function handle(): int
    {
        $rolle = config('rollen.'.$this->option('rolle'));
        if (! $rolle) {
            $this->error('Unbekannte Rolle. Möglich: '.implode(', ', array_keys(config('rollen'))));

            return self::FAILURE;
        }
        if (User::query()->exists() && ! $this->option('noch-einer')) {
            $this->error('Es gibt schon Nutzer. Weitere legst du in der Verwaltung unter „Nutzer“ an (oder mit --noch-einer).');

            return self::FAILURE;
        }
        if (User::where('email', $this->argument('email'))->exists()) {
            $this->error('Diese E-Mail-Adresse gibt es schon.');

            return self::FAILURE;
        }
        $passwort = Passwort::erzeugen();
        User::create([
            'name' => $this->argument('name'),
            'email' => $this->argument('email'),
            'password' => $passwort,
            'funktionen' => array_map(fn ($f) => $f->value, $rolle['funktionen']),
            'muss_passwort_aendern' => true,
        ]);
        $this->info('Nutzer angelegt mit Vorlage „'.$rolle['name'].'“.');
        $this->line('Einmalpasswort (wird nur jetzt angezeigt, persönlich weitergeben): '.$passwort);

        return self::SUCCESS;
    }
}

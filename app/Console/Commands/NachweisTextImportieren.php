<?php

namespace App\Console\Commands;

use App\Enums\NachweisArt;
use App\Models\NachweisText;
use Illuminate\Console\Command;

class NachweisTextImportieren extends Command
{
    protected $signature = 'nachweise:text-importieren {art : sicherheit, foto oder hygiene} {datei : Textdatei mit dem Wortlaut} {--titel=} {--hinweise= : Textdatei mit den Datenschutzhinweisen} {--zusatzfrage=}';

    protected $description = 'Legt den Text eines Nachweises als neue Fassung an, aus einer Datei außerhalb des Repositorys.';

    public function handle(): int
    {
        $art = NachweisArt::tryFrom($this->argument('art'));
        if (! $art) {
            $this->error('Unbekannte Art.');

            return self::FAILURE;
        }
        $lesen = fn (string $pfad) => is_file($pfad) ? trim(file_get_contents($pfad)) : null;
        $text = $lesen($this->argument('datei'));
        if (! $text) {
            $this->error('Textdatei nicht gefunden oder leer.');

            return self::FAILURE;
        }
        $hinweise = $this->option('hinweise') ? $lesen($this->option('hinweise')) : null;
        $alt = NachweisText::aktuell($art);
        NachweisText::create(['art' => $art->value, 'version' => ($alt?->version ?? 0) + 1, 'titel' => $this->option('titel') ?: $art->bezeichnung(), 'text' => $text,
            'hinweise' => $hinweise, 'zusatzfrage' => $this->option('zusatzfrage') ?: null, 'anhang_pfad' => $alt?->anhang_pfad, 'anhang_name' => $alt?->anhang_name]);
        $this->info($art->bezeichnung().': Fassung '.(($alt?->version ?? 0) + 1).' angelegt.');

        return self::SUCCESS;
    }
}

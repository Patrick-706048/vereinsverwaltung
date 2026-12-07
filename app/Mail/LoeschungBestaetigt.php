<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Bestätigung an die Person, die um Löschung gebeten hat. Enthält selbst keine gespeicherten Daten. */
class LoeschungBestaetigt extends Mailable
{
    public function __construct(public bool $geloescht, public ?string $bis)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Deine Anfrage zur Löschung deiner Daten');
    }

    public function content(): Content
    {
        $text = $this->geloescht
            ? 'wir haben deine personenbezogenen Daten gelöscht beziehungsweise anonymisiert.'
            : 'wir haben deine Daten für jede weitere Nutzung gesperrt. Ein Teil muss wegen gesetzlicher Aufbewahrungspflichten noch bis zum '.$this->bis.' bleiben und wird danach automatisch gelöscht.';

        return new Content(htmlString: '<p>Hallo,</p><p>'.e($text).'</p><p>'.e(config('app.verein_name')).'</p>'.view('mail.fuss')->render());
    }
}

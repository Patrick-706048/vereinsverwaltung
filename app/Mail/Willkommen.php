<?php

namespace App\Mail;

use App\Models\Person;
use App\Models\WillkommenText;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Willkommensmail: frei formulierbarer Text des Vorstands plus feste Angaben (Links, gespeicherte Daten). */
class Willkommen extends Mailable
{
    public function __construct(public Person $person, public WillkommenText $text)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->text->titel);
    }

    public function content(): Content
    {
        return new Content(view: 'mail.willkommen', with: ['verein' => config('app.verein_name'), 'datenschutz' => config('app.beitritt_datenschutz_url'), 'satzung' => config('app.beitritt_satzung_url')]);
    }
}

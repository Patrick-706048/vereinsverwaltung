<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class BeitrittBestaetigen extends Mailable
{
    public function __construct(public string $name, public string $link)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Bitte bestätige deinen Beitrittsantrag');
    }

    public function content(): Content
    {
        return new Content(htmlString: '<p>Hallo '.e($this->name).',</p><p>bitte bestätige deine E-Mail-Adresse für den Beitrittsantrag bei '.e(config('app.verein_name')).':</p><p><a href="'.e($this->link)
            .'">Antrag bestätigen</a></p><p>Der Link gilt 7 Tage. Wenn du keinen Antrag gestellt hast, ignoriere diese Mail, es wird dann nichts gespeichert.</p>'.view('mail.fuss')->render());
    }
}

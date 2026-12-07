<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class BeitrittEntscheidung extends Mailable
{
    public function __construct(public string $name, public bool $angenommen)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Dein Beitrittsantrag bei '.config('app.verein_name'));
    }

    public function content(): Content
    {
        $text = $this->angenommen ? 'der Vorstand hat deinen Antrag angenommen. Willkommen!' : 'der Vorstand hat deinen Antrag leider nicht angenommen. Bei Fragen melde dich gern beim Vorstand.';

        return new Content(htmlString: '<p>Hallo '.e($this->name).',</p><p>'.e($text).'</p><p>'.e(config('app.verein_name')).'</p>'.view('mail.fuss')->render());
    }
}

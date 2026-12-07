<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class BeitrittEingang extends Mailable
{
    public function __construct(public string $name)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Dein Beitrittsantrag ist eingegangen');
    }

    public function content(): Content
    {
        return new Content(view: 'mail.beitritt-eingang', with: ['verein' => config('app.verein_name')]);
    }
}

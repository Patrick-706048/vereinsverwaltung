<?php

namespace App\Mail;

use App\Models\Nachweis;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class NachweisBestaetigung extends Mailable
{
    public function __construct(public Nachweis $nachweis)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Bestätigung: '.$this->nachweis->artEnum()->bezeichnung());
    }

    public function content(): Content
    {
        return new Content(view: 'mail.bestaetigung', with: ['verein' => config('app.verein_name')]);
    }
}

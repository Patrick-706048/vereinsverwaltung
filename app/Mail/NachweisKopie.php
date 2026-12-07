<?php

namespace App\Mail;

use App\Models\Nachweis;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class NachweisKopie extends Mailable
{
    public function __construct(public Nachweis $nachweis)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Deine Kopie: '.$this->nachweis->artEnum()->bezeichnung());
    }

    public function content(): Content
    {
        return new Content(view: 'mail.kopie', with: ['verein' => config('app.verein_name')]);
    }

    public function attachments(): array
    {
        return [Attachment::fromStorageDisk('local', $this->nachweis->dokument_pfad)->as($this->nachweis->artEnum()->value.'-unterschrieben.pdf')->withMime('application/pdf')];
    }
}

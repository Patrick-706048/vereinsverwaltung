<?php

namespace App\Mail;

use App\Models\Nachweis;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Facades\Storage;

class NachweisEinladung extends Mailable
{
    public function __construct(public Nachweis $nachweis, private string $token)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->nachweis->artEnum()->bezeichnung().': bitte unterschreiben');
    }

    public function content(): Content
    {
        return new Content(view: 'mail.einladung', with: ['link' => route('unterschrift.zeigen', $this->token), 'verein' => config('app.verein_name')]);
    }

    public function attachments(): array
    {
        $text = $this->nachweis->text;
        if ($text->anhang_pfad && Storage::disk('local')->exists($text->anhang_pfad)) {
            return [Attachment::fromStorageDisk('local', $text->anhang_pfad)->as($text->anhang_name ?: 'Anhang.pdf')->withMime('application/pdf')];
        }

        return [];
    }
}

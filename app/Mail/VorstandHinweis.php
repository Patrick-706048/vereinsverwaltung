<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Enthält bewusst keine personenbezogenen Angaben. */
class VorstandHinweis extends Mailable
{
    public function __construct(public string $art)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Ein '.$this->art.' wartet auf den Vorstand');
    }

    public function content(): Content
    {
        return new Content(htmlString: '<p>In der Vereinsverwaltung wartet ein '.e($this->art).' auf eine Entscheidung. Bitte melde dich an: <a href="'.e(url('/')).'">'.e(url('/')).'</a></p>');
    }
}

<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class KuendigungBestaetigen extends Mailable
{
    public function __construct(public string $name, public string $link)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Bitte bestätige deine Kündigung');
    }

    public function content(): Content
    {
        return new Content(htmlString: '<p>Hallo '.e($this->name).',</p><p>du möchtest die Mitgliedschaft bei '.e(config('app.verein_name')).' beenden. Bitte bestätige das mit diesem Link:</p><p><a href="'
            .e($this->link).'">Kündigung bestätigen</a></p><p>Der Link gilt 7 Tage. Wenn du das nicht warst, ignoriere diese Mail, es passiert dann nichts.</p>'.view('mail.fuss')->render());
    }
}

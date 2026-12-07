<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Zahlen zur automatischen Löschung, ohne Namen. */
class WartungsBericht extends Mailable
{
    public function __construct(public array $zahlen)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Automatische Datenbereinigung durchgeführt');
    }

    public function content(): Content
    {
        $zeilen = collect($this->zahlen)->filter()->map(fn ($v, $k) => '<li>'.e($k).': '.(int) $v.'</li>')->implode('');

        return new Content(htmlString: '<p>Die Vereinsverwaltung hat nach den eingestellten Fristen aufgeräumt:</p><ul>'.$zeilen.'</ul><p>Einzelheiten stehen in der Verwaltung unter Personen › Löschkonzept.</p>');
    }
}

<?php

namespace App\Mail;

use Carbon\CarbonInterface;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class KuendigungEntscheidung extends Mailable
{
    public function __construct(public string $name, public bool $bestaetigt, public ?CarbonInterface $austritt)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->bestaetigt ? 'Bestätigung deiner Kündigung' : 'Rückfrage zu deiner Kündigung');
    }

    public function content(): Content
    {
        $text = $this->bestaetigt
            ? 'der Vorstand bestätigt deine Kündigung. Deine Mitgliedschaft endet zum '.$this->austritt->format('d.m.Y').'.'
            : 'wir konnten deine Kündigung keiner Mitgliedschaft eindeutig zuordnen. Bitte melde dich beim Vorstand.';

        return new Content(htmlString: '<p>Hallo '.e($this->name).',</p><p>'.e($text).'</p><p>'.e(config('app.verein_name')).'</p>'.view('mail.fuss')->render());
    }
}

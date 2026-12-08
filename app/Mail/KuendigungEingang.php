<?php

namespace App\Mail;

use Carbon\CarbonInterface;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class KuendigungEingang extends Mailable
{
    public function __construct(public string $name, public CarbonInterface $eingegangen, public ?CarbonInterface $fruehestens = null, public ?CarbonInterface $wunsch = null)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Eingang deiner Kündigung');
    }

    public function content(): Content
    {
        return new Content(htmlString: '<p>Hallo '.e($this->name).',</p><p>deine Kündigung ist am '.e($this->eingegangen->lokal()->format('d.m.Y \u\m H:i')).' Uhr bei '.e(config('app.verein_name'))
            .' eingegangen.</p><p>'.($this->fruehestens ? 'Nach der Satzung ist ein Austritt voraussichtlich frühestens zum <b>'.e($this->fruehestens->format('d.m.Y')).'</b> möglich. ' : '').($this->wunsch ? 'Dein Wunschdatum '.e($this->wunsch->format('d.m.Y')).' ist vermerkt. ' : '').'Der Vorstand bestätigt dir das Austrittsdatum in einer weiteren E-Mail.</p>'.view('mail.fuss')->render());
    }
}

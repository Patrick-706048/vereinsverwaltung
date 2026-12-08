<?php

namespace App\Http\Controllers;

use App\Models\Nachweis;
use App\Services\NachweisService;
use Illuminate\Http\Request;
use RuntimeException;

/** Öffentliche Seite hinter dem persönlichen Einmal-Link. */
class UnterschriftController extends Controller
{
    public static function regeln(): array
    {
        return ['name' => ['required', 'string', 'max:120'], 'gelesen' => ['accepted'], 'unterschrift' => ['required', 'string'],
            'sorgeberechtigt' => ['boolean'], 'oeffentlich' => ['boolean']];
    }

    private function finden(string $token): ?Nachweis
    {
        return Nachweis::with('person', 'projekt', 'text')->where('token_hash', app(NachweisService::class)->tokenHash($token))->first();
    }

    public function zeigen(string $token)
    {
        $n = $this->finden($token);
        if (! $n || $n->status() !== 'offen') {
            $kontakt = config('app.verein_kontakt');
            $text = match ($n?->status()) {
                'unterschrieben' => 'Diese Unterschrift wurde bereits abgegeben, vielen Dank. Wir haben dir per E-Mail '.($n->artEnum()->kopieAnPerson() ? 'eine Kopie' : 'eine Bestätigung').' geschickt. Du musst nichts weiter tun.',
                'nicht erteilt' => 'Deine Entscheidung ist gespeichert: Die Erlaubnis wurde nicht erteilt. Du musst nichts weiter tun.',
                default => 'Dieser Link ist nicht (mehr) gültig, vielleicht ist er abgelaufen.'.($kontakt ? ' Bitte wende dich an: '.$kontakt.'.' : ' Bitte wende dich an den Vorstand des Vereins.'),
            };

            return response()->view('unterschrift.hinweis', ['text' => $text], 410);
        }

        return view('unterschrift.formular', ['n' => $n, 'aktion' => route('unterschrift.absenden', $token)]);
    }

    public function absenden(Request $request, string $token, NachweisService $dienst)
    {
        $n = $this->finden($token);
        if (! $n || $n->status() !== 'offen') {
            return response()->view('unterschrift.hinweis', ['text' => 'Dieser Link ist nicht mehr gültig.'], 410);
        }
        if ($request->boolean('ablehnen')) {
            $a = $request->validate(['name' => ['required', 'string', 'max:120']]);
            if ($n->person->minderjaehrig() && ! $request->boolean('sorgeberechtigt')) {
                return back()->withErrors(['sorgeberechtigt' => 'Bei Minderjährigen entscheidet eine sorgeberechtigte Person.'])->withInput();
            }
            try {
                $dienst->ablehnen($n, $a['name'], $request->boolean('sorgeberechtigt'), 'link');
            } catch (RuntimeException $e) {
                return back()->withErrors(['unterschrift' => $e->getMessage()])->withInput();
            }

            return view('unterschrift.hinweis', ['text' => 'Gespeichert: Du hast die Foto- und Videoerlaubnis nicht erteilt. Dir entsteht dadurch kein Nachteil. Du kannst dieses Fenster jetzt schließen.']);
        }
        $d = $request->validate(self::regeln());
        if ($n->person->minderjaehrig() && ! $request->boolean('sorgeberechtigt')) {
            return back()->withErrors(['sorgeberechtigt' => 'Bei Minderjährigen unterschreibt eine sorgeberechtigte Person.'])->withInput();
        }
        try {
            $dienst->unterzeichnen($n, $d['name'], $d['unterschrift'], $request->boolean('sorgeberechtigt'),
                $n->artEnum()->value === 'foto' ? $request->boolean('oeffentlich') : null, 'link');
        } catch (RuntimeException $e) {
            return back()->withErrors(['unterschrift' => $e->getMessage()])->withInput();
        }

        $n->refresh();

        return view('unterschrift.hinweis', ['text' => 'Danke'.($d['name'] ? ', '.$d['name'] : '').'! Die Unterschrift für „'.$n->artEnum()->bezeichnung().'“ ist am '.$n->unterzeichnet_am->format('d.m.Y').' um '.$n->unterzeichnet_am->lokal()->format('H:i').' Uhr gespeichert.'
            .($n->person->empfaenger() ? ' Du bekommst gleich eine E-Mail '.($n->artEnum()->kopieAnPerson() ? 'mit einer PDF-Kopie.' : 'als Bestätigung.') : '').' Du kannst dieses Fenster jetzt schließen.']);
    }
}

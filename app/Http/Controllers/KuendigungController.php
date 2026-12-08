<?php

namespace App\Http\Controllers;

use App\Mail\KuendigungBestaetigen;
use App\Mail\KuendigungEingang;
use App\Mail\KuendigungEntscheidung;
use App\Mail\VorstandHinweis;
use App\Models\Kuendigung;
use App\Models\Person;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

/** Öffentlicher Kündigungsantrag mit Bestätigung per Mail, danach Entscheidung des Vorstands. */
class KuendigungController extends Controller
{
    public function formular()
    {
        return view('kuendigung.formular', ['zeit' => Crypt::encryptString((string) now()->timestamp)]);
    }

    public function absenden(Request $request)
    {
        try {
            $alter = now()->timestamp - (int) Crypt::decryptString((string) $request->input('zeit'));
        } catch (Throwable) {
            $alter = -1;
        }
        if ($request->filled('website') || $alter < 3 || $alter > 7200) {
            return view('kuendigung.danke');
        }
        $d = $request->validate(['name' => ['required', 'string', 'max:120'], 'email' => ['required', 'email', 'max:190'], 'grund' => ['nullable', 'string', 'max:1000'],
            'wunschdatum' => ['nullable', 'date', 'after_or_equal:today', 'before:+5 years']]);
        $offen = Kuendigung::where('email', $d['email'])->where('status', 'neu')->whereNull('bestaetigt_am')->first();
        $token = Str::random(48);
        if ($offen) {
            // Wer es noch einmal versucht, bekommt die Mail erneut mit frischem Link, der alte Link erlischt.
            $offen->update(['token_hash' => hash('sha256', $token)] + $d);
            $antrag = $offen;
        } elseif (! Kuendigung::where('email', $d['email'])->where('status', 'neu')->exists()) {
            $antrag = Kuendigung::create($d + ['token_hash' => hash('sha256', $token), 'status' => 'neu']);
        } else {
            $antrag = null; // schon eingegangen und in Bearbeitung
        }
        if ($antrag) {
            try {
                Mail::to($d['email'])->send(new KuendigungBestaetigen($d['name'], route('kuendigung.bestaetigen', $token)));
            } catch (Throwable $e) {
                report($e);
                if ($antrag->wasRecentlyCreated) {
                    $antrag->delete();
                }
            }
        }

        return view('kuendigung.danke', ['adresse' => $d['email']]);
    }

    public function bestaetigen(string $token)
    {
        $k = Kuendigung::where('token_hash', hash('sha256', $token))->first();
        if (! $k) {
            return response()->view('unterschrift.hinweis', ['text' => 'Dieser Link ist nicht mehr gültig. Du kannst die Kündigung erneut einreichen.'], 410);
        }
        if ($k->bestaetigt_am) {
            return response()->view('unterschrift.hinweis', ['text' => 'Deine Kündigung ist schon am '.$k->bestaetigt_am->lokal()->format('d.m.Y').' eingegangen. Du musst nichts weiter tun.']);
        }
        $k->update(['bestaetigt_am' => now()]);
        // Das Bestätigungsdatum ist der nachweisbare Eingang der Kündigung.
        try {
            Mail::to($k->email)->send(new KuendigungEingang($k->name, $k->bestaetigt_am, $k->vorschlagAustritt(), $k->wunschdatum));
            if ($hinweis = config('datenschutz.vorstand_benachrichtigung')) {
                Mail::to($hinweis)->send(new VorstandHinweis('Kündigungsantrag'));
            }
        } catch (Throwable $e) {
            report($e);
        }

        return response()->view('unterschrift.hinweis', ['text' => 'Danke, '.$k->name.'. Deine Kündigung ist am '.$k->bestaetigt_am->format('d.m.Y').' um '.$k->bestaetigt_am->lokal()->format('H:i').' Uhr eingegangen. Nach der Satzung ist ein Austritt frühestens zum '.$k->vorschlagAustritt()->format('d.m.Y').' möglich. '.($k->wunschdatum ? 'Dein Wunschdatum '.$k->wunschdatum->format('d.m.Y').' ist vermerkt. ' : '').'Der Vorstand bestätigt dir das Datum per E-Mail. Du kannst dieses Fenster schließen.']);
    }

    public function index()
    {
        Gate::authorize('mitglieder_verwalten');
        Person::austritteAnwenden();

        return view('kuendigung.index', [
            'offen' => Kuendigung::with('person')->where('status', 'neu')->orderByRaw('bestaetigt_am is null')->orderBy('bestaetigt_am')->orderBy('created_at')->get(),
            'erledigt' => Kuendigung::with('person')->whereIn('status', ['bestaetigt', 'abgelehnt'])->latest('bearbeitet_am')->limit(30)->get(),
        ]);
    }

    public function entscheiden(Request $request, Kuendigung $kuendigung): RedirectResponse
    {
        Gate::authorize('mitglieder_verwalten');
        abort_unless($kuendigung->status === 'neu', 422);
        $d = $request->validate(['entscheidung' => ['required', 'in:bestaetigt,abgelehnt'], 'person_id' => ['required_if:entscheidung,bestaetigt', 'nullable', 'exists:personen,id'],
            'austritt_zum' => ['required_if:entscheidung,bestaetigt', 'nullable', 'date']]);
        $ok = $d['entscheidung'] === 'bestaetigt';
        if ($ok) {
            Person::findOrFail($d['person_id'])->update(['austritt_zum' => $d['austritt_zum']]);
            Person::austritteAnwenden();
        }
        $kuendigung->update(['status' => $d['entscheidung'], 'person_id' => $ok ? $d['person_id'] : null, 'austritt_zum' => $ok ? $d['austritt_zum'] : null,
            'bearbeitet_von_user_id' => $request->user()->id, 'bearbeitet_am' => now()]);
        try {
            Mail::to($kuendigung->email)->send(new KuendigungEntscheidung($kuendigung->name, $ok, $ok ? $kuendigung->austritt_zum : null));
        } catch (Throwable $e) {
            report($e);
        }

        return back()->with('hinweis', $ok ? 'Kündigung bestätigt, Austritt zum '.$kuendigung->austritt_zum->format('d.m.Y').'.' : 'Antragsteller wurde um Rückfrage gebeten.');
    }
}

<?php

namespace App\Http\Controllers;

use App\Mail\BeitrittBestaetigen;
use App\Mail\BeitrittEingang;
use App\Mail\BeitrittEntscheidung;
use App\Mail\VorstandHinweis;
use App\Mail\Willkommen;
use App\Models\WillkommenText;
use App\Models\Beitrittsantrag;
use App\Models\Person;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

/** Öffentliches Beitrittsformular und Prüfung durch den Vorstand. */
class BeitrittController extends Controller
{
    public function formular()
    {
        return view('beitritt.formular', ['zeit' => Crypt::encryptString((string) now()->timestamp)]);
    }

    public function absenden(Request $request)
    {
        // Spamschutz: verstecktes Feld muss leer sein, das Formular muss 3 Sekunden bis 2 Stunden alt sein.
        try {
            $alter = now()->timestamp - (int) Crypt::decryptString((string) $request->input('zeit'));
        } catch (Throwable) {
            $alter = -1;
        }
        if ($request->filled('website') || $alter < 3 || $alter > 7200) {
            return view('beitritt.danke');
        }
        $d = $request->validate([
            'name' => ['required', 'string', 'max:120'], 'email' => ['required', 'email', 'max:190'],
            'strasse' => ['nullable', 'string', 'max:160'], 'plz' => ['nullable', 'string', 'max:10'], 'ort' => ['nullable', 'string', 'max:120'],
            'geburtsdatum' => ['required', 'date', 'before_or_equal:-'.config('verein.mindestalter').' years', 'after:1900-01-01'], 'bemerkung' => ['nullable', 'string', 'max:1000'],
            'sorgeberechtigte_name' => ['nullable', 'string', 'max:120'], 'sorgeberechtigte_email' => ['nullable', 'email', 'max:190'],
            'datenschutz' => ['accepted'],
        ]);
        $minder = now()->diffInYears($d['geburtsdatum'], true) < 18;
        if ($minder && (empty($d['sorgeberechtigte_name']) || empty($d['sorgeberechtigte_email']))) {
            return back()->withErrors(['sorgeberechtigte_name' => 'Bei Minderjährigen werden Name und E-Mail der Sorgeberechtigten gebraucht.'])->withInput();
        }
        // Nicht bestätigte Anträge werden nach 7 Tagen gelöscht.
        Beitrittsantrag::whereNull('bestaetigt_am')->where('created_at', '<', now()->subDays(config('datenschutz.unbestaetigte_beitritte_tage')))->delete();
        $kontakt = $minder ? $d['sorgeberechtigte_email'] : $d['email'];
        $offen = Beitrittsantrag::where('email', $d['email'])->where('status', 'neu')->whereNull('bestaetigt_am')->first();
        $token = Str::random(48);
        if ($offen) {
            // Wer es noch einmal versucht, bekommt die Mail erneut (mit frischem Link), der alte Link erlischt.
            $offen->update(['token_hash' => hash('sha256', $token)]);
            $antrag = $offen;
        } elseif (! Beitrittsantrag::where('email', $d['email'])->where('status', 'neu')->exists()) {
            $antrag = Beitrittsantrag::create(collect($d)->except('datenschutz')->all() + [
                'token_hash' => hash('sha256', $token), 'datenschutz_gelesen_am' => now(), 'status' => 'neu']);
        } else {
            $antrag = null; // schon bestätigt und in Bearbeitung
        }
        if ($antrag) {
            try {
                Mail::to($kontakt)->send(new BeitrittBestaetigen($d['name'], route('beitritt.bestaetigen', $token)));
            } catch (Throwable $e) {
                report($e);
                if ($antrag->wasRecentlyCreated) {
                    $antrag->delete();
                }
            }
        }

        // Immer dieselbe Antwort, damit niemand erfährt, ob eine Adresse schon bekannt ist.
        return view('beitritt.danke', ['adresse' => $kontakt]);
    }

    public function bestaetigen(string $token)
    {
        $antrag = Beitrittsantrag::where('token_hash', hash('sha256', $token))->first();
        if (! $antrag || $antrag->created_at->lt(now()->subDays(config('datenschutz.unbestaetigte_beitritte_tage')))) {
            return response()->view('unterschrift.hinweis', ['text' => 'Dieser Link ist nicht mehr gültig. Du kannst den Antrag erneut stellen.'], 410);
        }
        $neu = $antrag->bestaetigt_am === null;
        $antrag->update(['bestaetigt_am' => $antrag->bestaetigt_am ?? now(), 'token_hash' => null]);
        if ($neu) {
            try {
                Mail::to($antrag->minderjaehrig() ? $antrag->sorgeberechtigte_email : $antrag->email)->send(new BeitrittEingang($antrag->name));
            } catch (Throwable $e) {
                report($e);
            }
        }
        try {
            if ($hinweis = config('datenschutz.vorstand_benachrichtigung')) {
                Mail::to($hinweis)->send(new VorstandHinweis('Beitrittsantrag'));
            }
        } catch (Throwable $e) {
            report($e);
        }

        return response()->view('unterschrift.hinweis', ['text' => 'Danke, '.$antrag->name.'! Deine E-Mail-Adresse ist bestätigt und dein Antrag liegt jetzt dem Vorstand vor. '.(config('app.beitritt_hinweis') ?: 'Der Vorstand entscheidet über die Aufnahme und meldet sich danach per E-Mail bei dir.').' Du kannst dieses Fenster schließen.']);
    }

    public function index()
    {
        Gate::authorize('mitglieder_verwalten');
        Beitrittsantrag::whereNull('bestaetigt_am')->where('created_at', '<', now()->subDays(config('datenschutz.unbestaetigte_beitritte_tage')))->delete();

        $offen = Beitrittsantrag::whereNotNull('bestaetigt_am')->where('status', 'neu')->orderBy('bestaetigt_am')->get();
        $doppelt = [];
        foreach ($offen as $a) {
            $h = [];
            if ($p = Person::whereRaw('lower(email) = ?', [mb_strtolower($a->email)])->first()) {
                $h[] = 'Es gibt schon eine Person mit dieser E-Mail: '.$p->name.($p->ist_mitglied ? ' (Mitglied)' : '').'.';
            }
            if ($n = $offen->where('id', '!=', $a->id)->filter(fn ($x) => mb_strtolower($x->name) === mb_strtolower($a->name) || mb_strtolower($x->email) === mb_strtolower($a->email))->count()) {
                $h[] = 'Es liegen '.($n + 1).' Anträge mit gleichem Namen oder gleicher E-Mail vor.';
            }
            $doppelt[$a->id] = $h;
        }

        return view('beitritt.index', [
            'doppelt' => $doppelt,
            'offen' => $offen,
            'erledigt' => Beitrittsantrag::whereIn('status', ['angenommen', 'abgelehnt'])->latest('bearbeitet_am')->limit(30)->get(),
        ]);
    }

    public function entscheiden(Request $request, Beitrittsantrag $antrag): RedirectResponse
    {
        Gate::authorize('mitglieder_verwalten');
        $d = $request->validate(['entscheidung' => ['required', 'in:angenommen,abgelehnt']]);
        abort_unless($antrag->status === 'neu' && $antrag->bestaetigt_am, 422);
        $angenommen = $d['entscheidung'] === 'angenommen';
        if ($angenommen) {
            $person = Person::create(['name' => $antrag->name, 'email' => $antrag->email, 'ist_mitglied' => true, 'geburtsdatum' => $antrag->geburtsdatum,
                'sorgeberechtigte_email' => $antrag->sorgeberechtigte_email, 'sorgeberechtigte_name' => $antrag->sorgeberechtigte_name]);
            $willkommen = WillkommenText::aktuell();
        }
        $antrag->update(['status' => $d['entscheidung'], 'bearbeitet_von_user_id' => $request->user()->id, 'bearbeitet_am' => now()]);
        $adresse = $antrag->minderjaehrig() ? $antrag->sorgeberechtigte_email : $antrag->email;
        try {
            Mail::to($adresse)->send(new BeitrittEntscheidung($antrag->name, $angenommen));
            if ($angenommen && $willkommen) {
                Mail::to($adresse)->send(new Willkommen($person, $willkommen));
            }
        } catch (Throwable $e) {
            report($e);
        }

        return back()->with('hinweis', $antrag->name.($angenommen ? ' ist aufgenommen und steht unter „Personen“.' : ': Antrag abgelehnt.'));
    }
}

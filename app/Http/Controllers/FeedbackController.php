<?php

namespace App\Http\Controllers;

use App\Models\Feedback;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;

class FeedbackController extends Controller
{
    public function formular(Request $request)
    {
        $seite = $this->seite((string) $request->query('seite'));

        return view('feedback.formular', ['seite' => $seite, 'meine' => Feedback::where('user_id', $request->user()->id)->latest('id')->limit(30)->get()]);
    }

    public function speichern(Request $request): RedirectResponse
    {
        $schluessel = 'feedback:'.$request->user()->id;
        if (RateLimiter::tooManyAttempts($schluessel, 10)) {
            return back()->withErrors(['text' => 'Zu viele Rückmeldungen in kurzer Zeit. Bitte später wieder.'])->withInput();
        }
        $d = $request->validate([
            'art' => ['required', Rule::in(array_keys(Feedback::ARTEN))],
            'text' => ['required', 'string', 'min:10', 'max:'.config('feedback.max_zeichen')],
            'seite' => ['nullable', 'string', 'max:200'],
        ]);
        RateLimiter::hit($schluessel, 3600);
        $text = Feedback::bereinigen($d['text'], config('feedback.max_zeichen'));
        $verdacht = Feedback::verdaechtig($d['text']);
        $f = Feedback::create(['user_id' => $request->user()->id, 'art' => $d['art'], 'text' => $text, 'seite' => $this->seite((string) ($d['seite'] ?? '')),
            'status' => $verdacht ? 'verdaechtig' : 'neu', 'verdacht' => $verdacht]);
        Feedback::ereignis($f, 'nutzer', 'eingereicht', ['verdacht' => $verdacht]);

        return redirect()->route('feedback.formular')->with('hinweis', 'Danke für deine Rückmeldung.'.($verdacht ? ' Sie wird zuerst von einem Menschen angesehen.' : ''));
    }

    /** Nur interne Pfade ohne Abfrage, damit nichts Fremdes gespeichert wird. */
    private function seite(string $s): ?string
    {
        return preg_match('~^/[A-Za-z0-9_\-/]{0,150}$~', $s) ? $s : null;
    }

    public function alle(Request $request)
    {
        Gate::authorize('feedback_verwalten');
        $status = (string) $request->query('status');
        $liste = Feedback::with('user')->when(isset(Feedback::STATUS[$status]), fn ($q) => $q->where('status', $status))->orderByRaw("case status when 'zur_freigabe' then 0 when 'verdaechtig' then 1 when 'neu' then 2 else 3 end")->latest('id')->limit(200)->get();

        return view('feedback.alle', ['liste' => $liste, 'status' => $status, 'zaehler' => Feedback::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status')]);
    }

    public function entscheiden(Request $request, Feedback $feedback): RedirectResponse
    {
        Gate::authorize('feedback_verwalten');
        $d = $request->validate(['entscheidung' => ['required', Rule::in(['freigegeben', 'abgelehnt', 'erledigt'])]]);
        abort_if($d['entscheidung'] !== 'erledigt' && $feedback->status !== 'zur_freigabe', 422);
        $feedback->update(['status' => $d['entscheidung'], 'entschieden_von_user_id' => $request->user()->id, 'entschieden_am' => now()]);
        Feedback::ereignis($feedback, 'nutzer', $d['entscheidung'], ['von' => $request->user()->id]);

        return back()->with('hinweis', ['freigegeben' => 'Freigegeben. Die Umsetzung wird beim nächsten Durchlauf begonnen.', 'abgelehnt' => 'Abgelehnt.', 'erledigt' => 'Als erledigt markiert.'][$d['entscheidung']]);
    }

    /** Ein Mensch hat einen auffälligen Eintrag geprüft und für harmlos befunden. */
    public function unbedenklich(Request $request, Feedback $feedback): RedirectResponse
    {
        Gate::authorize('feedback_verwalten');
        abort_unless($feedback->status === 'verdaechtig', 422);
        $feedback->update(['status' => 'neu', 'verdacht' => false, 'entschieden_von_user_id' => $request->user()->id, 'entschieden_am' => now()]);
        Feedback::ereignis($feedback, 'nutzer', 'als_unbedenklich_geprueft', ['von' => $request->user()->id]);

        return back()->with('hinweis', 'Als unbedenklich geprüft, geht in die normale Bearbeitung.');
    }
}

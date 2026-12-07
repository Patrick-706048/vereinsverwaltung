<?php

namespace App\Http\Controllers;

use App\Enums\Funktion;
use App\Models\User;
use App\Support\Passwort;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class NutzerController extends Controller
{
    public function index()
    {
        Gate::authorize('rechte_verwalten');

        return view('nutzer.index', ['nutzer' => User::orderBy('name')->get(), 'funktionen' => Funktion::cases()]);
    }

    public function anlegen(Request $request): RedirectResponse
    {
        Gate::authorize('rechte_verwalten');
        $d = $request->validate(['name' => ['required', 'string', 'max:120'], 'email' => ['required', 'email', 'max:190', 'unique:users,email']]);
        $pw = Passwort::erzeugen();
        User::create($d + ['password' => $pw, 'funktionen' => [], 'muss_passwort_aendern' => true]);

        return back()->with('neues_passwort', ['name' => $d['name'], 'passwort' => $pw]);
    }

    public function funktionen(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('rechte_verwalten');
        $d = $request->validate(['funktionen' => ['array'], 'funktionen.*' => [Rule::enum(Funktion::class)]]);
        $neu = array_values(array_unique($d['funktionen'] ?? []));
        if (User::letzteRechteverwaltung($user) && ! in_array(Funktion::RechteVerwalten->value, $neu, true)) {
            return back()->withErrors(['funktionen' => 'Mindestens eine Person muss die Rechte verwalten können.']);
        }
        $user->update(['funktionen' => $neu]);

        return back()->with('hinweis', 'Funktionen von '.$user->name.' gespeichert.');
    }

    /** Übernimmt die Funktionen einer Rolle als Vorlage. Danach lassen sie sich einzeln anpassen. */
    public function rolle(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('rechte_verwalten');
        $d = $request->validate(['rolle' => ['required', Rule::in(array_keys(config('rollen')))]]);
        $neu = array_map(fn ($f) => $f->value, config('rollen.'.$d['rolle'].'.funktionen'));
        if (User::letzteRechteverwaltung($user) && ! in_array(Funktion::RechteVerwalten->value, $neu, true)) {
            return back()->withErrors(['funktionen' => 'Mindestens eine Person muss die Rechte verwalten können.']);
        }
        $user->update(['funktionen' => $neu]);

        return back()->with('hinweis', 'Vorlage „'.config('rollen.'.$d['rolle'].'.name').'“ für '.$user->name.' übernommen. Einzelne Funktionen lassen sich noch ändern.');
    }

    public function aktiv(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('rechte_verwalten');
        if ($user->aktiv && ($user->is($request->user()) || User::letzteRechteverwaltung($user))) {
            return back()->withErrors(['funktionen' => 'Dieses Konto kann nicht gesperrt werden.']);
        }
        $user->update(['aktiv' => ! $user->aktiv]);

        return back()->with('hinweis', $user->name.($user->aktiv ? ' ist wieder aktiv.' : ' ist gesperrt.'));
    }

    public function zuruecksetzen(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('rechte_verwalten');
        $request->validate(['was' => ['required', Rule::in(['passwort', 'zwei-faktor'])]]);
        if ($request->input('was') === 'zwei-faktor') {
            $user->forceFill(['totp_secret' => null, 'totp_bestaetigt_am' => null, 'totp_letzter_schritt' => null, 'totp_wiederherstellung' => null])->save();

            return back()->with('hinweis', 'Zwei-Faktor von '.$user->name.' zurückgesetzt. Bei der nächsten Anmeldung wird er neu eingerichtet.');
        }
        $pw = Passwort::erzeugen();
        $user->update(['password' => $pw, 'muss_passwort_aendern' => true]);

        return back()->with('neues_passwort', ['name' => $user->name, 'passwort' => $pw]);
    }
}

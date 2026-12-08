<?php

namespace App\Http\Controllers;

use App\Enums\Funktion;
use App\Models\Person;
use App\Models\User;
use App\Support\Passwort;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class NutzerController extends Controller
{
    public function index()
    {
        Gate::authorize('rechte_verwalten');

        return view('nutzer.index', ['nutzer' => User::with('person')->orderBy('name')->get(), 'funktionen' => Funktion::cases(), 'frei' => Person::verknuepfbar()->orderBy('name')->get()]);
    }

    public function anlegen(Request $request): RedirectResponse
    {
        Gate::authorize('rechte_verwalten');
        $d = $request->validate(['name' => ['required', 'string', 'max:120'], 'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'person_wahl' => ['nullable', 'string', 'max:20']]);
        $wahl = (string) ($d['person_wahl'] ?? '');
        unset($d['person_wahl']);

        if ($wahl === '') {
            $name = mb_strtolower(trim($d['name']));
            $mail = mb_strtolower($d['email']);
            $gleich = fn (?string $a, string $b) => mb_strtolower(trim((string) $a)) === $b;
            // Vergleich in PHP, damit auch Umlaute unabhängig von der Datenbank gleich behandelt werden
            $treffer = Person::verknuepfbar()->get()->filter(fn (Person $p) => $gleich($p->name, $name) || $gleich($p->email, $mail));
            $einer = $treffer->count() === 1 ? $treffer->first() : null;
            if (! $einer || ! $gleich($einer->name, $name) || ! $gleich($einer->email, $mail)) {
                // direkt zum Formular springen, es steht unter der Nutzerliste
                return redirect()->to(route('nutzer.index').'#neu')->withInput()->with('person_abfrage', $treffer->pluck('id')->all());
            }
            $wahl = (string) $einer->id;
        }

        $pw = Passwort::erzeugen();
        $person = DB::transaction(function () use ($d, $wahl, $pw) {
            $person = $this->personZurWahl($wahl, $d['name'], $d['email']);
            User::create($d + ['password' => $pw, 'funktionen' => [], 'muss_passwort_aendern' => true, 'person_id' => $person?->id]);

            return $person;
        });

        return back()->with('neues_passwort', ['name' => $d['name'], 'passwort' => $pw])
            ->with('hinweis', $person ? 'Nutzer angelegt und mit der Person „'.$person->name.'“ verknüpft.' : 'Nutzer ohne Verknüpfung angelegt.');
    }

    /** Verknüpft einen vorhandenen Nutzer nachträglich oder löst die Verknüpfung. */
    public function person(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('rechte_verwalten');
        $wahl = $request->validate(['person_wahl' => ['required', 'string', 'max:20']])['person_wahl'];
        $name = mb_strtolower(trim($user->name));
        if ($wahl === 'neu' && Person::whereNull('anonymisiert_am')->get()->contains(fn (Person $p) => mb_strtolower(trim($p->name)) === $name)) {
            return back()->withErrors(['person_wahl' => 'Eine Person mit diesem Namen gibt es schon. Bitte in der Liste auswählen. Sind es wirklich zwei, zuerst unter „Personen“ anlegen.']);
        }
        DB::transaction(fn () => $user->update(['person_id' => $this->personZurWahl($wahl, $user->name, $user->email)?->id]));

        return back()->with('hinweis', 'Verknüpfung von '.$user->name.' gespeichert.');
    }

    /** „ohne“, „neu“ oder die Nummer einer noch freien Person. */
    private function personZurWahl(string $wahl, string $name, string $email): ?Person
    {
        if ($wahl === 'ohne') {
            return null;
        }
        if ($wahl === 'neu') {
            return Person::create(['name' => $name, 'email' => $email, 'ist_mitglied' => false]);
        }

        return Person::verknuepfbar()->find((int) $wahl)
            ?? throw ValidationException::withMessages(['person_wahl' => 'Diese Person kann nicht verknüpft werden.']);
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

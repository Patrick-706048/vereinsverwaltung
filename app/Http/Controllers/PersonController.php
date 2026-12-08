<?php

namespace App\Http\Controllers;

use App\Models\Person;
use App\Models\Projekt;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PersonController extends Controller
{
    private function regeln(): array
    {
        return ['name' => ['required', 'string', 'max:120'], 'email' => ['nullable', 'email', 'max:190'], 'ist_mitglied' => ['boolean'], 'mitwirkung' => ['boolean'], 'bewirtung' => ['boolean'],
            'geburtsdatum' => ['nullable', 'date', 'before:today'], 'sorgeberechtigte_email' => ['nullable', 'email', 'max:190'], 'sorgeberechtigte_name' => ['nullable', 'string', 'max:120']];
    }

    public function index(Request $request)
    {
        Gate::authorize('mitglieder_verwalten');
        Person::austritteAnwenden();
        $q = trim((string) $request->query('q'));
        $personen = Person::when($q !== '', fn ($w) => $w->where('name', 'like', '%'.str_replace(['%', '_'], ['\\%', '\\_'], $q).'%'))->orderBy('name')->get();

        return view('personen.index', ['personen' => $personen, 'q' => $q]);
    }

    public function anlegen(Request $request): RedirectResponse
    {
        Gate::authorize('mitglieder_verwalten');
        $d = $request->validate($this->regeln());
        foreach (['ist_mitglied', 'mitwirkung', 'bewirtung'] as $haken) {
            $d[$haken] = $request->boolean($haken);
        }
        $person = Person::create($d);

        return redirect()->route('personen.bearbeiten', $person)->with('hinweis', 'Person „'.$person->name.'“ wurde angelegt. Hier kannst du die Angaben noch ergänzen.');
    }

    public function bearbeiten(Person $person)
    {
        Gate::authorize('mitglieder_verwalten');

        return view('personen.bearbeiten', ['person' => $person->load('projekte')]);
    }

    public function aendern(Request $request, Person $person): RedirectResponse
    {
        Gate::authorize('mitglieder_verwalten');
        $d = $request->validate($this->regeln());
        foreach (['ist_mitglied', 'mitwirkung', 'bewirtung'] as $haken) {
            $d[$haken] = $request->boolean($haken);
        }
        $person->update($d);

        return back()->with('hinweis', 'Gespeichert.');
    }

    public function beteiligen(Request $request, Projekt $projekt): RedirectResponse
    {
        Gate::authorize('projekt-pflegen', $projekt);
        $d = $request->validate(['person_id' => ['required', \Illuminate\Validation\Rule::exists('personen', 'id')->whereNull('anonymisiert_am')]]);
        $projekt->beteiligte()->syncWithoutDetaching([$d['person_id']]);

        return back()->with('hinweis', 'Person zum Projekt hinzugefügt.');
    }

    /** Haken Mitwirkung und Bewirtung direkt in der Beteiligtenliste. */
    public function aufgabenfeld(Request $request, Projekt $projekt, Person $person): RedirectResponse
    {
        Gate::authorize('projekt-pflegen', $projekt);
        abort_unless($projekt->beteiligte()->whereKey($person->id)->exists(), 404);
        $person->update(['mitwirkung' => $request->boolean('mitwirkung'), 'bewirtung' => $request->boolean('bewirtung')]);

        return back()->with('hinweis', 'Gespeichert für '.$person->name.'.');
    }

    public function entfernen(Projekt $projekt, Person $person): RedirectResponse
    {
        Gate::authorize('projekt-pflegen', $projekt);
        $projekt->beteiligte()->detach($person->id);

        return back();
    }
}

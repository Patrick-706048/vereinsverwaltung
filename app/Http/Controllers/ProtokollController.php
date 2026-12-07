<?php

namespace App\Http\Controllers;

use App\Models\Protokoll;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/** Protokolle sind nicht öffentlich: lesen dürfen alle mit Login, verwalten nur mit Funktion. */
class ProtokollController extends Controller
{
    public function index(Request $request)
    {
        $art = (string) $request->query('art');

        return view('protokolle.index', ['protokolle' => Protokoll::when(isset(Protokoll::ARTEN[$art]), fn ($q) => $q->where('art', $art))->orderByDesc('datum')->get(), 'art' => $art]);
    }

    public function speichern(Request $request): RedirectResponse
    {
        Gate::authorize('protokolle_verwalten');
        $d = $request->validate(['titel' => ['required', 'string', 'max:200'], 'art' => ['required', Rule::in(array_keys(Protokoll::ARTEN))], 'datum' => ['required', 'date'],
            'datei' => ['required', 'file', 'mimes:pdf,docx,odt', 'max:15360']]);
        $datei = $request->file('datei');
        Protokoll::create(['titel' => $d['titel'], 'art' => $d['art'], 'datum' => $d['datum'], 'datei_pfad' => $datei->store('protokolle/'.date('Y', strtotime($d['datum'])), 'local'),
            'datei_name' => mb_substr(preg_replace('/[^\pL\pN._ -]/u', '_', $datei->getClientOriginalName()), 0, 120), 'datei_sha256' => hash_file('sha256', $datei->getRealPath()),
            'hochgeladen_von_user_id' => $request->user()->id]);

        return back()->with('hinweis', 'Protokoll gespeichert. Gehört dazu eine Aufgabe? Du kannst sie auf der Startseite mit „Erledigt“ abhaken.');
    }

    public function datei(Protokoll $protokoll)
    {
        abort_unless(Storage::disk('local')->exists($protokoll->datei_pfad), 404);

        return Storage::disk('local')->download($protokoll->datei_pfad, $protokoll->datei_name);
    }

    public function aendern(Request $request, Protokoll $protokoll): RedirectResponse
    {
        Gate::authorize('protokolle_verwalten');
        $protokoll->update($request->validate(['titel' => ['required', 'string', 'max:200'], 'art' => ['required', Rule::in(array_keys(Protokoll::ARTEN))], 'datum' => ['required', 'date']]));

        return back()->with('hinweis', 'Gespeichert.');
    }

    public function loeschen(Protokoll $protokoll): RedirectResponse
    {
        Gate::authorize('protokolle_verwalten');
        $protokoll->delete();

        return back()->with('hinweis', 'Protokoll entfernt (die Datei bleibt zur Sicherheit im Archiv).');
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\DokumentOrdner;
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
        $art = in_array($art, Protokoll::SITZUNGEN, true) ? $art : '';

        return view('protokolle.index', ['art' => $art, 'protokolle' => Protokoll::whereIn('art', $art ? [$art] : Protokoll::SITZUNGEN)->orderByDesc('datum')->get()]);
    }

    public function dokumente(Request $request)
    {
        $suche = trim((string) $request->query('q'));
        $dokumente = Protokoll::whereNotIn('art', Protokoll::SITZUNGEN)
            ->when($suche !== '', fn ($q) => $q->where('titel', 'like', '%'.str_replace(['%', '_'], ['\\%', '\\_'], $suche).'%'))
            ->orderByDesc('datum')->get()->groupBy(fn ($p) => $p->ordner_id ?? 0);

        return view('protokolle.dokumente', ['dokumente' => $dokumente, 'ordner' => DokumentOrdner::orderBy('name')->get(), 'suche' => $suche]);
    }

    public function ordnerAnlegen(Request $request): RedirectResponse
    {
        Gate::authorize('protokolle_verwalten');
        DokumentOrdner::create($request->validate(['name' => ['required', 'string', 'max:80', 'unique:dokument_ordner,name']]));

        return back()->with('hinweis', 'Ordner angelegt.');
    }

    public function ordnerAendern(Request $request, DokumentOrdner $ordner): RedirectResponse
    {
        Gate::authorize('protokolle_verwalten');
        $ordner->update($request->validate(['name' => ['required', 'string', 'max:80', Rule::unique('dokument_ordner', 'name')->ignore($ordner->id)]]));

        return back()->with('hinweis', 'Ordner umbenannt.');
    }

    /** Beim Löschen eines Ordners bleiben die Dokumente erhalten und liegen danach „ohne Ordner“. */
    public function ordnerLoeschen(DokumentOrdner $ordner): RedirectResponse
    {
        Gate::authorize('protokolle_verwalten');
        Protokoll::withTrashed()->where('ordner_id', $ordner->id)->update(['ordner_id' => null]);
        $ordner->delete();

        return back()->with('hinweis', 'Ordner entfernt, die Dokumente liegen jetzt ohne Ordner.');
    }

    public function speichern(Request $request): RedirectResponse
    {
        Gate::authorize('protokolle_verwalten');
        $d = $request->validate(['titel' => ['required', 'string', 'max:200'], 'art' => ['required', Rule::in(array_keys(Protokoll::ARTEN))], 'datum' => ['required', 'date'], 'ordner_id' => ['nullable', 'exists:dokument_ordner,id'],
            'datei' => ['required', 'file', 'mimes:pdf,docx,odt', 'max:15360']]);
        $datei = $request->file('datei');
        Protokoll::create(['titel' => $d['titel'], 'art' => $d['art'], 'datum' => $d['datum'], 'datei_pfad' => $datei->store('protokolle/'.date('Y', strtotime($d['datum'])), 'local'),
            'datei_name' => mb_substr(preg_replace('/[^\pL\pN._ -]/u', '_', $datei->getClientOriginalName()), 0, 120), 'datei_sha256' => hash_file('sha256', $datei->getRealPath()),
            'hochgeladen_von_user_id' => $request->user()->id, 'ordner_id' => in_array($d['art'], Protokoll::SITZUNGEN, true) ? null : ($d['ordner_id'] ?? null)]);

        return back()->with('hinweis', 'Gespeichert. Gehört dazu eine Aufgabe? Du kannst sie auf der Startseite mit „Erledigt“ abhaken.');
    }

    public function datei(Protokoll $protokoll)
    {
        abort_unless(Storage::disk('local')->exists($protokoll->datei_pfad), 404);

        return Storage::disk('local')->download($protokoll->datei_pfad, $protokoll->datei_name);
    }

    public function aendern(Request $request, Protokoll $protokoll): RedirectResponse
    {
        Gate::authorize('protokolle_verwalten');
        $d = $request->validate(['titel' => ['required', 'string', 'max:200'], 'art' => ['required', Rule::in(array_keys(Protokoll::ARTEN))], 'datum' => ['required', 'date'], 'ordner_id' => ['nullable', 'exists:dokument_ordner,id']]);
        $d['ordner_id'] = in_array($d['art'], Protokoll::SITZUNGEN, true) ? null : ($d['ordner_id'] ?? null);
        $protokoll->update($d);

        return back()->with('hinweis', 'Gespeichert.');
    }

    public function loeschen(Protokoll $protokoll): RedirectResponse
    {
        Gate::authorize('protokolle_verwalten');
        $protokoll->delete();

        return back()->with('hinweis', 'Aus der Liste entfernt (die Datei bleibt zur Sicherheit im Archiv).');
    }
}

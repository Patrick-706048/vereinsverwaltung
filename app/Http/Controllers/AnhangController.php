<?php

namespace App\Http\Controllers;

use App\Models\Projekt;
use App\Models\ProjektAnhang;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

/** Links (zum Beispiel zu Fotos und Videos) und Dateien eines Projekts. Lesen dürfen alle mit Login. */
class AnhangController extends Controller
{
    public function link(Request $request, Projekt $projekt): RedirectResponse
    {
        Gate::authorize('projekt-anhaenge', $projekt);
        $d = $request->validate([
            'titel' => ['required', 'string', 'max:120'],
            // nur Webadressen; andere Schemata wie javascript: oder data: sind ausgeschlossen
            'url' => ['required', 'string', 'max:500', 'url:http,https', 'regex:#^https?://[^\s]+$#i'],
        ], ['url.*' => 'Bitte eine vollständige Webadresse eintragen, die mit https:// beginnt.']);
        $projekt->anhaenge()->create(['art' => 'link', 'titel' => $d['titel'], 'url' => trim($d['url']), 'hinzugefuegt_von_user_id' => $request->user()->id]);

        return back()->with('hinweis', 'Link gespeichert.');
    }

    public function datei(Request $request, Projekt $projekt): RedirectResponse
    {
        Gate::authorize('projekt-anhaenge', $projekt);
        $d = $request->validate(['titel' => ['required', 'string', 'max:120'], 'datei' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,docx,odt,xlsx,ods,txt', 'max:15360']],
            ['datei.*' => 'Die Datei ist nicht erlaubt (PDF, Foto, Word, Excel, Text oder OpenDocument, bis 15 MB). Videos bitte als Link ablegen.']);
        $datei = $request->file('datei');
        $projekt->anhaenge()->create(['art' => 'datei', 'titel' => $d['titel'], 'datei_pfad' => $datei->store('anhaenge/'.$projekt->id, 'local'),
            'datei_name' => mb_substr(preg_replace('/[^\pL\pN._ -]/u', '_', $datei->getClientOriginalName()), 0, 120), 'datei_sha256' => hash_file('sha256', $datei->getRealPath()),
            'hinzugefuegt_von_user_id' => $request->user()->id]);

        return back()->with('hinweis', 'Datei gespeichert.');
    }

    public function laden(ProjektAnhang $anhang)
    {
        abort_unless($anhang->art === 'datei' && $anhang->datei_pfad && Storage::disk('local')->exists($anhang->datei_pfad), 404);

        return Storage::disk('local')->download($anhang->datei_pfad, $anhang->datei_name);
    }

    public function entfernen(ProjektAnhang $anhang): RedirectResponse
    {
        Gate::authorize('projekt-anhaenge', $anhang->projekt);
        $anhang->delete();

        return back()->with('hinweis', 'Aus der Liste entfernt. Eine hochgeladene Datei bleibt zur Sicherheit im Archiv.');
    }
}

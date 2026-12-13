<?php

namespace App\Http\Controllers;

use App\Models\Beleg;
use App\Models\Projekt;
use App\Models\ProjektAbschluss;
use App\Services\NachweisService;
use App\Services\Projektpruefung;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Ansehen darf die Prüfung auch die Projektleitung; abschließen, öffnen und den Bericht laden nur, wer Projekte verwaltet. */
class AbschlussController extends Controller
{
    public function show(Request $request, Projekt $projekt, Projektpruefung $pruefung)
    {
        abort_unless($request->user()->can('projekte_verwalten') || $request->user()->leitet($projekt->id), 403);

        return view('projekte.abschluss', ['projekt' => $projekt, 'punkte' => $pruefung->punkte($projekt),
            'abschluesse' => $projekt->abschluesse()->with('user')->latest('id')->get()]);
    }

    public function abschliessen(Request $request, Projekt $projekt, Projektpruefung $pruefung, NachweisService $nachweise): RedirectResponse
    {
        Gate::authorize('projekte_verwalten');
        abort_if($projekt->abgeschlossen(), 422);
        $gruende = array_map(fn ($g) => trim((string) $g), (array) $request->input('gruende', []));
        $punkte = $pruefung->punkte($projekt);
        $fehlt = [];
        foreach ($punkte as $p) {
            if ($p['muss'] && $p['offen'] && (($gruende[$p['key']] ?? '') === '' || mb_strlen($gruende[$p['key']]) > 300)) {
                $fehlt['gruende.'.$p['key']] = 'Bitte kurz begründen (höchstens 300 Zeichen): '.$p['titel'];
            }
        }
        if ($fehlt) {
            throw ValidationException::withMessages($fehlt);
        }
        $html = view('pdf.abschluss', ['projekt' => $projekt->load('leitung'), 'punkte' => $punkte, 'gruende' => $gruende,
            'matrix' => $nachweise->matrix($projekt, $projekt->nachweisJahr()),
            'anhaenge' => $projekt->anhaenge()->get(),
            'belege' => Beleg::where('projekt_id', $projekt->id)->whereNull('storniert_am')->orderBy('rechnungsdatum')->get(),
            'von' => $request->user()->name, 'verein' => config('app.verein_name')])->render();
        $pdf = new Dompdf();
        $pdf->setOptions((new Options())->set('isRemoteEnabled', false)->set('isPhpEnabled', false));
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('A4');
        $pdf->render();
        $inhalt = $pdf->output();
        $pfad = 'abschluesse/'.$projekt->id.'-'.Str::random(16).'.pdf';
        Storage::disk('local')->put($pfad, $inhalt);
        ProjektAbschluss::create(['projekt_id' => $projekt->id, 'user_id' => $request->user()->id, 'bericht_pfad' => $pfad, 'bericht_sha256' => hash('sha256', $inhalt)]);

        return back()->with('hinweis', 'Projekt abgeschlossen. Der Bericht ist abgelegt.');
    }

    public function oeffnen(Request $request, Projekt $projekt): RedirectResponse
    {
        Gate::authorize('projekte_verwalten');
        $d = $request->validate(['grund' => ['required', 'string', 'max:300']]);
        $projekt->abschluesse()->whereNull('wieder_geoeffnet_am')->update(['wieder_geoeffnet_am' => now(), 'wieder_geoeffnet_von_user_id' => $request->user()->id, 'wieder_geoeffnet_grund' => $d['grund']]);

        return back()->with('hinweis', 'Projekt wieder geöffnet. Der alte Bericht bleibt erhalten.');
    }

    public function bericht(ProjektAbschluss $abschluss)
    {
        Gate::authorize('projekte_verwalten');
        abort_unless($abschluss->bericht_pfad && Storage::disk('local')->exists($abschluss->bericht_pfad), 404);

        return Storage::disk('local')->download($abschluss->bericht_pfad, 'abschlussbericht-'.$abschluss->projekt_id.'-'.$abschluss->created_at->format('Y-m-d').'.pdf');
    }
}

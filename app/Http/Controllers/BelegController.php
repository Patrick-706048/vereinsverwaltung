<?php

namespace App\Http\Controllers;

use App\Enums\BelegStatus;
use App\Models\Beleg;
use App\Models\Projekt;
use App\Models\User;
use App\Services\ERechnung;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class BelegController extends Controller
{
    private function pruefen(): void
    {
        Gate::authorize('belege-sehen');
    }

    private function kasse(Request $request): bool
    {
        return $request->user()->can('belege_erstatten');
    }

    /** Die Kasse sieht alle Belege, andere die eigenen und als Projektleitung die ihrer Projekte. */
    private function sichtbar(Request $request): Builder
    {
        return Beleg::query()->when(! $this->kasse($request), fn ($q) => $q->where(fn ($w) => $w->where('eingereicht_von_user_id', $request->user()->id)
            ->orWhereIn('projekt_id', $request->user()->geleiteteProjektIds())));
    }

    private function laden(Request $request, Beleg $beleg): Beleg
    {
        $this->pruefen();
        abort_unless($this->kasse($request) || $beleg->eingereicht_von_user_id === $request->user()->id || $request->user()->leitet($beleg->projekt_id), 403);

        return $beleg;
    }

    /** Abgeschlossenen Projekten werden keine neuen Belege zugeordnet. */
    private static function projektOffen(?int $bisher = null): \Closure
    {
        return function (string $feld, mixed $wert, \Closure $fehler) use ($bisher) {
            if ((int) $wert !== $bisher && Projekt::find((int) $wert)?->abgeschlossen()) {
                $fehler('Dieses Projekt ist abgeschlossen.');
            }
        };
    }

    public static function protokollieren(Beleg $beleg, ?User $user, string $aktion, array $details = []): void
    {
        $beleg->protokoll()->create(['user_id' => $user?->id, 'aktion' => $aktion, 'details' => $details ?: null]);
    }

    public static function betragZuCent(string $eingabe): ?int
    {
        $s = trim(str_replace(['€', ' '], '', $eingabe));
        $s = str_contains($s, ',') ? str_replace(',', '.', str_replace('.', '', $s)) : $s;
        if (! preg_match('/^\d{1,7}(\.\d{1,2})?$/', $s)) {
            return null;
        }
        $cent = (int) round(((float) $s) * 100);

        return $cent > 0 ? $cent : null;
    }

    public function index(Request $request)
    {
        $this->pruefen();
        $q = $this->sichtbar($request)->with('einreicher', 'projekt')->latest('rechnungsdatum')->latest('id');
        if ($request->filled('status') && BelegStatus::tryFrom((string) $request->query('status'))) {
            $q->where('status', $request->query('status'))->whereNull('storniert_am');
        }
        $belege = $q->limit(300)->get();
        $zuErstatten = $this->kasse($request)
            ? Beleg::with('einreicher')->where('status', 'privat_gezahlt')->whereNull('storniert_am')->get()->groupBy('eingereicht_von_user_id') : collect();

        return view('belege.index', ['belege' => $belege, 'zuErstatten' => $zuErstatten, 'filter' => $request->query('status'),
            'zaehler' => $this->sichtbar($request)->whereNull('storniert_am')->selectRaw('status, count(*) as n, sum(betrag_cent) as summe')->groupBy('status')->get()->keyBy('status')]);
    }

    public function neu(Request $request)
    {
        Gate::authorize('belege-neu');
        $nurEigene = ! $request->user()->can('belege_erfassen'); // Projektleitung ohne allgemeines Belegrecht

        return view('belege.neu', ['nurEigene' => $nurEigene, 'projekte' => Projekt::offen()->when($nurEigene, fn ($q) => $q->where('leitung_user_id', $request->user()->id))->orderByDesc('termin')->get(['id', 'name'])]);
    }

    public function speichern(Request $request, ERechnung $erechnung): RedirectResponse
    {
        Gate::authorize('belege-neu');
        if (! $request->user()->can('belege_erfassen')) {
            abort_unless($request->user()->leitet($request->integer('projekt_id') ?: null), 403);
        }
        $request->validate([
            'datei' => ['required'],
            'status' => ['required', Rule::in(['unbezahlt', 'privat_gezahlt', 'vom_verein_bezahlt'])],
            'projekt_id' => ['nullable', 'exists:projekte,id', self::projektOffen()],
            'titel' => ['nullable', 'string', 'max:200'], 'lieferant' => ['nullable', 'string', 'max:200'], 'betrag' => ['nullable', 'string', 'max:20'],
            'rechnungsdatum' => ['nullable', 'date'], 'faelligkeit' => ['nullable', 'date'],
        ]);
        // Eine oder zwei Dateien: bei E-Rechnungen das XML (Original) und die lesbare PDF-Kopie.
        $dateien = array_values(array_filter(Arr::wrap($request->file('datei'))));
        if (count($dateien) < 1 || count($dateien) > 2) {
            return back()->withErrors(['datei' => 'Bitte eine oder zwei Dateien wählen (Original und lesbare Kopie).'])->withInput();
        }
        foreach ($dateien as $d) {
            $v = Validator::make(['f' => $d], ['f' => ['file', 'mimes:pdf,jpg,jpeg,png,xml', 'max:10240']], ['f.*' => 'Die Datei "'.$d->getClientOriginalName().'" ist nicht erlaubt (PDF, Foto oder XML, bis 10 MB).']);
            if ($v->fails()) {
                return back()->withErrors(['datei' => $v->errors()->first('f')])->withInput();
            }
        }
        // Original ist die Datei, aus der sich eine E-Rechnung lesen lässt, sonst die erste.
        $analysen = array_map(fn ($d) => $erechnung->analysieren($d->getContent()), $dateien);
        $oIdx = collect($analysen)->search(fn ($a) => $a !== null);
        $oIdx = $oIdx === false ? 0 : $oIdx;
        $datei = $dateien[$oIdx];
        $lese = count($dateien) === 2 ? $dateien[1 - $oIdx] : null;
        if ($lese && in_array(strtolower($lese->getClientOriginalExtension()), ['xml'], true)) {
            return back()->withErrors(['datei' => 'Die zweite Datei muss eine lesbare Kopie sein (PDF oder Foto), nicht noch ein XML.'])->withInput();
        }
        $inhalt = $datei->getContent();
        $e = $analysen[$oIdx]['kern'] ?? [];
        $betrag = $request->filled('betrag') ? self::betragZuCent($request->input('betrag')) : ($e['betrag_cent'] ?? null);
        $daten = [
            'titel' => $request->input('titel') ?: ($e['lieferant'] ?? null),
            'lieferant' => $request->input('lieferant') ?: ($e['lieferant'] ?? null),
            'rechnungsnummer' => $e['rechnungsnummer'] ?? null,
            'iban' => $e['iban'] ?? null,
            'betrag_cent' => $betrag,
            'rechnungsdatum' => $request->input('rechnungsdatum') ?: ($e['rechnungsdatum'] ?? null),
            'faelligkeit' => $request->input('faelligkeit') ?: ($e['faelligkeit'] ?? null),
        ];
        $fehler = [];
        if (! $daten['titel']) {
            $fehler['titel'] = 'Bitte einen Zweck eintragen.';
        }
        if (! $daten['betrag_cent']) {
            $fehler['betrag'] = 'Bitte einen gültigen Betrag eintragen, z. B. 42,90.';
        }
        if (! $daten['rechnungsdatum']) {
            $fehler['rechnungsdatum'] = 'Bitte das Rechnungsdatum eintragen.';
        }
        if ($fehler) {
            return back()->withErrors($fehler)->withInput();
        }
        $status = BelegStatus::from($request->input('status'));
        $name = fn ($f) => mb_substr(preg_replace('/[^\pL\pN._ -]/u', '_', $f->getClientOriginalName()), 0, 120);
        $beleg = Beleg::create($daten + [
            'status' => $status->value, 'eingereicht_von_user_id' => $request->user()->id, 'projekt_id' => $request->input('projekt_id') ?: null,
            'datei_pfad' => $datei->store('belege/'.date('Y'), 'local'), 'datei_name' => $name($datei),
            'datei_mime' => (string) $datei->getMimeType(), 'datei_sha256' => hash('sha256', $inhalt), 'e_rechnung' => $e !== [],
            'rechnungsdetails' => $analysen[$oIdx]['details'] ?? null,
            'lesekopie_pfad' => $lese?->store('belege/'.date('Y'), 'local'), 'lesekopie_name' => $lese ? $name($lese) : null,
            'lesekopie_mime' => $lese ? (string) $lese->getMimeType() : null, 'lesekopie_sha256' => $lese ? hash('sha256', $lese->getContent()) : null,
            'bezahlt_am' => $status === BelegStatus::VomVereinBezahlt ? now() : null,
        ]);
        self::protokollieren($beleg, $request->user(), 'hochgeladen', ['status' => $status->value, 'e_rechnung' => $e !== [], 'mit_lesekopie' => $lese !== null]);

        $doppelt = Beleg::where('datei_sha256', $beleg->datei_sha256)->whereKeyNot($beleg->id)->whereNull('storniert_am')->exists();

        return redirect()->route('belege.show', $beleg)->with('hinweis', ($e !== [] ? 'Beleg gespeichert, Angaben aus der E-Rechnung übernommen.' : 'Beleg gespeichert.')
            .($doppelt ? ' Achtung: Dieselbe Datei wurde schon einmal hochgeladen. Bitte prüfen, ob der Beleg doppelt ist.' : ''));
    }

    public function show(Request $request, Beleg $beleg)
    {
        $this->laden($request, $beleg);

        return view('belege.show', ['b' => $beleg->load('einreicher', 'projekt', 'protokoll.user'), 'kasse' => $this->kasse($request),
            'aenderbar' => self::darfAendern($beleg, $request->user()), 'betragAenderbar' => self::betragAenderbar($beleg),
            'projekte' => Projekt::when(! $request->user()->can('belege_erfassen') && ! $this->kasse($request), fn ($q) => $q->where(fn ($w) => $w->where('leitung_user_id', $request->user()->id)->orWhere('id', $beleg->projekt_id)))->orderByDesc('termin')->get(['id', 'name'])]);
    }

    /** Wer darf korrigieren? Die Kasse immer, Einreichende nur, solange noch nicht bezahlt oder erstattet ist. */
    public static function darfAendern(Beleg $beleg, User $user): bool
    {
        return ! $beleg->storniert_am && ($user->can('belege_erstatten')
            || ($beleg->eingereicht_von_user_id === $user->id && in_array($beleg->status, ['unbezahlt', 'privat_gezahlt'], true)));
    }

    /** Betrag und Datum bleiben fest, sobald Geld geflossen ist oder eine E-Rechnung maßgeblich ist. */
    public static function betragAenderbar(Beleg $beleg): bool
    {
        return ! $beleg->e_rechnung && in_array($beleg->status, ['unbezahlt', 'privat_gezahlt'], true);
    }

    public function aendern(Request $request, Beleg $beleg): RedirectResponse
    {
        $this->laden($request, $beleg);
        abort_unless(self::darfAendern($beleg, $request->user()), 403);
        $d = $request->validate(['titel' => ['required', 'string', 'max:200'], 'lieferant' => ['nullable', 'string', 'max:200'],
            'projekt_id' => ['nullable', 'exists:projekte,id', self::projektOffen($beleg->projekt_id)], 'betrag' => ['nullable', 'string', 'max:20'], 'rechnungsdatum' => ['nullable', 'date']]);
        $neu = ['titel' => $d['titel'], 'lieferant' => $d['lieferant'] ?? null, 'projekt_id' => isset($d['projekt_id']) ? (int) $d['projekt_id'] : null];
        if (self::betragAenderbar($beleg)) {
            if (! empty($d['betrag'])) {
                $neu['betrag_cent'] = self::betragZuCent($d['betrag'])
                    ?? throw \Illuminate\Validation\ValidationException::withMessages(['betrag' => 'Bitte einen gültigen Betrag eintragen, z. B. 42,90.']);
            }
            if (! empty($d['rechnungsdatum'])) {
                $neu['rechnungsdatum'] = $d['rechnungsdatum'];
            }
        }
        $beleg->fill($neu);
        $aenderungen = [];
        foreach (array_keys($beleg->getDirty()) as $feld) {
            $vorher = $beleg->getOriginal($feld);
            $aenderungen[$feld] = $vorher instanceof \DateTimeInterface ? $vorher->format('Y-m-d') : $vorher;
        }
        if ($aenderungen) {
            $beleg->save();
            self::protokollieren($beleg, $request->user(), 'geaendert', ['vorher' => $aenderungen]);
        }

        return back()->with('hinweis', 'Beleg gespeichert.');
    }

    public function datei(Request $request, Beleg $beleg)
    {
        $this->laden($request, $beleg);
        abort_unless(Storage::disk('local')->exists($beleg->datei_pfad), 404);

        return Storage::disk('local')->download($beleg->datei_pfad, $beleg->datei_name);
    }

    public function lesekopie(Request $request, Beleg $beleg)
    {
        $this->laden($request, $beleg);
        abort_unless($beleg->lesekopie_pfad && Storage::disk('local')->exists($beleg->lesekopie_pfad), 404);

        return Storage::disk('local')->download($beleg->lesekopie_pfad, $beleg->lesekopie_name);
    }

    public function status(Request $request, Beleg $beleg): RedirectResponse
    {
        $this->laden($request, $beleg);
        $aktion = $request->validate(['aktion' => ['required', Rule::in(['privat_gezahlt', 'vom_verein_bezahlt', 'erstattet'])]])['aktion'];
        $user = $request->user();
        // Ansehen als Projektleitung reicht nicht, um am Status fremder Belege etwas zu ändern.
        abort_unless($this->kasse($request) || $beleg->eingereicht_von_user_id === $user->id, 403);
        if ($beleg->storniert_am) {
            return back()->withErrors(['aktion' => 'Dieser Beleg ist storniert.']);
        }
        $fehler = null;
        switch ($aktion) {
            case 'privat_gezahlt':
                $fehler = $beleg->status !== 'unbezahlt' ? 'Nur unbezahlte Belege können als privat gezahlt markiert werden.' : null;
                break;
            case 'vom_verein_bezahlt':
                if (! $this->kasse($request)) {
                    abort(403);
                }
                $fehler = $beleg->status !== 'unbezahlt' ? 'Nur unbezahlte Belege können als vom Verein bezahlt markiert werden.' : null;
                break;
            case 'erstattet':
                if (! $this->kasse($request)) {
                    abort(403);
                }
                if ($beleg->status !== 'privat_gezahlt') {
                    $fehler = 'Nur privat gezahlte Belege können als erstattet markiert werden.';
                } elseif ($beleg->eingereicht_von_user_id === $user->id) {
                    $fehler = 'Eigene Auslagen erstattet eine andere Person mit dieser Funktion (Vier-Augen-Prinzip).';
                }
                break;
        }
        if ($fehler) {
            return back()->withErrors(['aktion' => $fehler]);
        }
        $vorher = $beleg->status;
        match ($aktion) {
            'privat_gezahlt' => $beleg->update(['status' => 'privat_gezahlt']),
            'vom_verein_bezahlt' => $beleg->update(['status' => 'vom_verein_bezahlt', 'bezahlt_am' => now()]),
            'erstattet' => $beleg->update(['status' => 'erstattet', 'erstattet_am' => now(), 'erstattet_von_user_id' => $user->id]),
        };
        self::protokollieren($beleg, $user, 'status', ['von' => $vorher, 'nach' => $beleg->status]);

        return back()->with('hinweis', 'Status: '.$beleg->statusEnum()->bezeichnung().'.');
    }

    public function storno(Request $request, Beleg $beleg): RedirectResponse
    {
        Gate::authorize('belege_erstatten');
        $d = $request->validate(['grund' => ['required', 'string', 'max:200']]);
        abort_if($beleg->storniert_am, 422);
        $beleg->update(['storniert_am' => now(), 'storno_grund' => $d['grund']]);
        self::protokollieren($beleg, $request->user(), 'storniert', ['grund' => $d['grund']]);

        return back()->with('hinweis', 'Beleg storniert. Er bleibt zur Nachvollziehbarkeit erhalten.');
    }

    public function csv(Request $request)
    {
        Gate::authorize('belege_erstatten');
        $alle = $request->query('jahr') === 'alle';
        $jahr = (int) $request->query('jahr', now()->year);
        $zeilen = Beleg::with('einreicher', 'projekt')->when(! $alle, fn ($q) => $q->whereYear('rechnungsdatum', $jahr))->orderBy('rechnungsdatum')->orderBy('id')->get();
        $saeubern = fn ($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'".$v : (string) $v;
        $aus = "\xEF\xBB\xBF".implode(';', ['Nr', 'Rechnungsdatum', 'Rechnungsnummer', 'Lieferant', 'Zweck', 'Betrag EUR', 'Status', 'Bezahlt am', 'Erstattet am', 'Betrag wirksam EUR', 'Netto EUR', 'USt EUR', 'IBAN', 'Zahlungsreferenz', 'E-Rechnung', 'Eingereicht von', 'Projekt', 'Storniert', 'Datei', 'SHA-256'])."\r\n";
        foreach ($zeilen as $b) {
            $aus .= implode(';', array_map(fn ($v) => '"'.str_replace('"', '""', $saeubern($v)).'"', [
                $b->id, $b->rechnungsdatum->format('d.m.Y'), $b->rechnungsnummer, $b->lieferant, $b->titel, number_format($b->betrag_cent / 100, 2, ',', ''),
                $b->storniert_am ? 'storniert' : $b->statusEnum()->bezeichnung(), $b->bezahlt_am?->format('d.m.Y'), $b->erstattet_am?->format('d.m.Y'), $b->storniert_am ? '0,00' : number_format($b->betrag_cent / 100, 2, ',', ''),
                isset($b->rechnungsdetails['netto_cent']) ? number_format($b->rechnungsdetails['netto_cent'] / 100, 2, ',', '') : '', isset($b->rechnungsdetails['steuer_cent']) ? number_format($b->rechnungsdetails['steuer_cent'] / 100, 2, ',', '') : '',
                $b->iban, $b->rechnungsdetails['verwendungszweck'] ?? '', $b->e_rechnung ? 'ja' : 'nein', $b->einreicher->name, $b->projekt?->name,
                $b->storniert_am ? 'ja: '.$b->storno_grund : '', $b->datei_name, $b->datei_sha256]))."\r\n";
        }

        return response($aus, 200, ['Content-Type' => 'text/csv; charset=UTF-8', 'Content-Disposition' => 'attachment; filename="belege-'.($alle ? 'alle-jahre' : $jahr).'.csv"']);
    }
}

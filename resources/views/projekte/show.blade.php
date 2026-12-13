@extends('layouts.app')
@section('titel', $projekt->name)
@section('inhalt')
<p class="hint"><a href="{{ route('projekte.index') }}">Projekte</a> › {{ $projekt->reihe->name }} › <b>{{ $projekt->name }}</b></p>
<h2>{{ $projekt->name }}</h2>
<x-hilfe k="projekt_show" />
<p class="dim">Termin <b>{{ $projekt->termin->translatedFormat('D, d. F Y') }}</b>
 · {{ $projekt->tageBisTermin() >= 0 ? 'noch '.$projekt->tageBisTermin().' Tage' : 'vorbei' }}
 · Projektleitung: <b>{{ $projekt->leitung?->name ?? 'niemand' }}</b></p>
@if($projekt->abgeschlossen())<p class="pill ok" style="display:inline-block">abgeschlossen</p>@endif
@foreach($errors->all() as $e)<div class="err">{{ $e }}</div>@endforeach
@if($matrix !== null)
@php($zu = $projekt->abgeschlossen())
@php($farben = ['unterschrieben'=>'ok','widerrufen'=>'bad','nicht erteilt'=>'info','offen'=>'warn','abgelaufen'=>'bad','fehlt'=>'dim','nicht nötig'=>'dim'])
@php($zeilen = collect($matrix)->map(function ($z) {
    $z['fehlt'] = collect(\App\Enums\NachweisArt::cases())->contains(fn ($a) => $z['person']->braucht($a) && ! in_array($z['stand'][$a->value]?->status(), $a->value === 'foto' ? ['unterschrieben', 'nicht erteilt', 'widerrufen'] : ['unterschrieben'], true));

    return $z;
})->sortByDesc('fehlt'))
<div class="card"><header><h3>Nachweise der Beteiligten</h3><span class="pill {{ $zeilen->where('fehlt', true)->isEmpty() ? 'ok' : 'warn' }}">{{ $zeilen->where('fehlt', true)->count() }} von {{ $zeilen->count() }} offen</span></header>
 <x-hilfe k="projekt_nachweise" />
 @php($zeigen = $kompakt ? $zeilen->where('fehlt', true) : $zeilen)
 @php($rest = $kompakt ? $zeilen->where('fehlt', false) : collect())
 @forelse($zeigen as $z)
  @include('projekte._nachweiszeile')
 @empty<p class="dim">{{ $zeilen->isEmpty() ? 'Noch keine Beteiligten. Unten unter „Beteiligte“ hinzufügen.' : 'Alle Nachweise sind vollständig.' }}</p>@endforelse
 @if($rest->isNotEmpty())<details class="aendern"><summary>{{ $rest->count() }} weitere Personen (vollständig)</summary>@foreach($rest as $z)@include('projekte._nachweiszeile')@endforeach</details>@endif
 @can('projekt-nachweise-senden', $projekt) @if(! $zu)
 <x-fenster id="mails-senden" titel="Per E-Mail zum Unterschreiben schicken" knopf="E-Mails senden …" aufklapper="Per E-Mail zum Unterschreiben schicken"><span class="btn-gruppe">
  @foreach(\App\Enums\NachweisArt::cases() as $art)
   <form method="post" action="{{ route('nachweise.senden', $projekt) }}" onsubmit="return confirm('{{ $art->bezeichnung() }} jetzt per E-Mail an alle Beteiligten senden, die noch nicht gültig unterschrieben haben?')">@csrf<input type="hidden" name="art" value="{{ $art->value }}"><button>{{ $art->bezeichnung() }} senden</button></form>
  @endforeach</span></x-fenster>
 @endif @endcan
</div>
@endif
<div class="grid"><div class="card"><small class="dim">AUFGABEN</small>
 <div class="big">{{ $erledigt }} <span class="dim" style="font-size:16px">von {{ $gesamt }} erledigt</span></div>
 <div class="bar"><i style="width:{{ $gesamt ? round($erledigt / $gesamt * 100) : 0 }}%"></i></div></div></div>
@can('projekt-pflegen', $projekt)<p><label><input type="checkbox" id="pflegen"> Aufgaben ändern oder ergänzen</label></p>@endcan
@foreach($projekt->bereiche as $bereich)
 @php($offenAnz = $bereich->aufgaben->reject->erledigt()->count())
 @php($dringend = $bereich->aufgaben->contains(fn ($x) => in_array($x->status(), ['bald', 'ueberfaellig'], true)) || $bereich->verantwortlich_user_id === auth()->id())
 @if($kompakt)<details class="card" id="bereich-{{ $bereich->id }}" @if($dringend || session('offen_bereich') == $bereich->id) open @endif><summary>{{ $bereich->name }} <span class="dim">· {{ $offenAnz }} offen{{ $bereich->verantwortlich ? ' · '.$bereich->verantwortlich->name : '' }}</span></summary>@else<div class="card">@endif
 <header>@unless($kompakt)<h3>{{ $bereich->name }}</h3>@endunless
  @can('projekt-pflegen', $projekt)
  <details class="aendern"><summary>Verantwortlich: {{ $bereich->verantwortlich?->name ?? 'niemand' }} (ändern)</summary>
  <form method="post" action="{{ route('bereiche.verantwortlich', $bereich) }}" class="row" style="border:0;padding:0">@csrf @method('PATCH')
   <select name="verantwortlich_user_id" style="width:auto"><option value="">ohne Verantwortliche</option>@foreach($nutzer as $n)<option value="{{ $n->id }}" @selected($bereich->verantwortlich_user_id === $n->id)>{{ $n->name }}</option>@endforeach</select><button>Setzen</button></form></details>
  @else
  <span class="dim">{{ $bereich->verantwortlich ? 'verantwortlich: '.$bereich->verantwortlich->name : 'ohne Verantwortliche' }}</span>
  @endcan</header>
  @foreach($bereich->aufgaben as $a)
   @php($klasse = ['erledigt'=>'ok','bald'=>'warn','ueberfaellig'=>'bad','offen'=>'info'][$a->status()])
   <div class="row kompakt">
    @if(auth()->user()->can('projekt-pflegen', $projekt) || (auth()->user()->can('aufgaben_bearbeiten') && $bereich->verantwortlich_user_id === auth()->id()))
     <form method="post" action="{{ route('aufgaben.erledigt', $a) }}">@csrf @method('PATCH')<button title="{{ $a->erledigt() ? 'Aufgabe wieder öffnen' : 'Aufgabe als erledigt markieren' }}" style="padding:5px 10px;font-size:13px">{{ $a->erledigt() ? 'Wieder öffnen' : 'Erledigt' }}</button></form>
    @else <input type="checkbox" disabled {{ $a->erledigt() ? 'checked' : '' }}> @endif
    <span class="t">{{ $a->titel }}@if($a->faelligkeit())<br><span class="hint">fällig {{ $a->faelligkeit()->format('d.m.Y') }} ({{ abs($a->tage_vor_termin) }} Tage {{ $a->tage_vor_termin >= 0 ? 'vorher' : 'nachher' }})</span>@endif</span>
    <span class="pill {{ $klasse }}">{{ ['erledigt'=>'erledigt','bald'=>'bald fällig','ueberfaellig'=>'überfällig','offen'=>'offen'][$a->status()] }}</span></div>
   @can('projekt-pflegen', $projekt)<div class="pflege"><x-aufgabe-aendern :aufgabe="$a" :aendern="route('aufgaben.aendern', $a)" :loeschen="route('aufgaben.loeschen', $a)" /></div>@endcan
  @endforeach
  @can('projekt-pflegen', $projekt)
  <details class="aendern pflege"><summary>+ Aufgabe</summary><form method="post" action="{{ route('aufgaben.anlegen', $bereich) }}" class="row">@csrf
   <input class="t" name="titel" type="text" placeholder="Neue Aufgabe" required>
   <input name="tage_vor_termin" type="number" placeholder="Tage vor dem Termin" style="width:170px"><button>Hinzufügen</button></form></details>
  @endcan
 @if($kompakt)</details>@else</div>@endif
@endforeach
@can('projekt-pflegen', $projekt)
<details class="card pflege"><summary>+ Verantwortungsbereich</summary><form method="post" action="{{ route('bereiche.anlegen', $projekt) }}">@csrf
 <div class="row" style="border:0"><input class="t" name="name" type="text" required aria-label="Neuer Verantwortungsbereich"><button>Anlegen</button></div></form></details>
@endcan
@php($links = $projekt->anhaenge->where('art', 'link'))
@php($dateien = $projekt->anhaenge->where('art', 'datei'))
@php($darfAnhang = auth()->user()->can('projekt-anhaenge', $projekt))
<div class="card"><header><h3>Fotos, Videos und Anhänge</h3><span class="pill info">{{ $projekt->anhaenge->count() }}</span></header>
 <x-hilfe k="anhaenge" />
 @if($matrix !== null && ($ohneErlaubnis ?? []))<p class="warn">Keine Foto- und Videoerlaubnis von: {{ implode(', ', $ohneErlaubnis) }}. Von diesen Personen bitte nichts veröffentlichen.</p>@endif
 @foreach($links as $a)<div class="row"><a class="t" href="{{ $a->url }}" target="_blank" rel="noopener noreferrer">{{ $a->titel }}</a><span class="hint">{{ $a->host() }}</span>
  @if($darfAnhang)<form method="post" action="{{ route('anhang.entfernen', $a) }}" onsubmit="return confirm('Link aus der Liste entfernen?')">@csrf @method('DELETE')<button>Entfernen</button></form>@endif</div>@endforeach
 @foreach($dateien as $a)<div class="row"><a class="t" href="{{ route('anhang.laden', $a) }}">{{ $a->titel }}</a><span class="hint">{{ $a->datei_name }}</span>
  @if($darfAnhang)<form method="post" action="{{ route('anhang.entfernen', $a) }}" onsubmit="return confirm('Datei aus der Liste entfernen? Sie bleibt im Archiv.')">@csrf @method('DELETE')<button>Entfernen</button></form>@endif</div>@endforeach
 @if($projekt->anhaenge->isEmpty())<p class="dim">Noch nichts hinterlegt.</p>@endif
 @if($darfAnhang)
 <details class="aendern" @if($errors->has('url') || $errors->has('datei') || $errors->has('titel')) open @endif><summary>+ Link hinzufügen (Fotos, Videos, Alben)</summary>
  <form method="post" action="{{ route('anhang.link', $projekt) }}" class="row">@csrf
   <input class="t" name="titel" type="text" placeholder="Titel, z. B. Fotos Premiere" required maxlength="120" value="{{ old('titel') }}" aria-label="Titel">
   <input class="t" name="url" type="url" placeholder="https://…" required maxlength="500" value="{{ old('url') }}" aria-label="Webadresse" style="background:var(--bg);color:var(--text);border:1px solid var(--line);border-radius:8px;padding:9px 12px;font:inherit;width:100%">
   <button>Speichern</button></form></details>
 <details class="aendern"><summary>+ Datei hinzufügen</summary>
  <form method="post" action="{{ route('anhang.datei', $projekt) }}" enctype="multipart/form-data" class="row">@csrf
   <input class="t" name="titel" type="text" placeholder="Titel" required maxlength="120" aria-label="Titel">
   <input name="datei" type="file" required accept=".pdf,.jpg,.jpeg,.png,.docx,.odt,.xlsx,.ods,.txt" aria-label="Datei"><button>Hochladen</button>
   <span class="hint">PDF, Foto, Word, Excel oder Text, bis 15 MB. Videos und viele Fotos besser als Link ablegen.</span></form></details>
 @endif
</div>
<details class="card" @if($projekt->beteiligte->isEmpty() || session('hinweis') === 'Person zum Projekt hinzugefügt.') open @endif><summary>Beteiligte ({{ $projekt->beteiligte->count() }})</summary>
 <x-hilfe k="projekt_beteiligte" />
 @forelse($projekt->beteiligte as $b)
  <div class="row"><span class="t">{{ $b->name }} <span class="dim">{{ $b->ist_mitglied ? 'Mitglied' : 'Gast' }}{{ $b->minderjaehrig() ? ', minderjährig' : '' }}</span></span>
   @can('projekt-pflegen', $projekt)<form method="post" action="{{ route('beteiligte.haken', [$projekt, $b]) }}" class="nowrap">@csrf @method('PATCH')
     <label><input type="checkbox" name="mitwirkung" value="1" @checked($b->mitwirkung) onchange="this.form.submit()"> Mitwirkung</label>
     <label><input type="checkbox" name="bewirtung" value="1" @checked($b->bewirtung) onchange="this.form.submit()"> Bewirtung</label>
     <noscript><button>Speichern</button></noscript></form>
   <form method="post" action="{{ route('beteiligte.weg', [$projekt, $b]) }}">@csrf @method('DELETE')<button onclick="return confirm('Aus diesem Projekt entfernen?')">Entfernen</button></form>@endcan</div>
 @empty<p class="dim">Noch keine Beteiligten.</p>@endforelse
 @can('projekt-pflegen', $projekt)
 <form method="post" action="{{ route('beteiligte.hinzu', $projekt) }}" class="row">@csrf
  <select name="person_id" style="width:auto;flex:1">@foreach($personen->whereNotIn('id', $projekt->beteiligte->pluck('id')) as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select><button>Hinzufügen</button></form>
 @endcan
</details>
@php($darfAbschluss = auth()->user()->can('projekte_verwalten') || auth()->user()->leitet($projekt->id))
@if($darfAbschluss || auth()->user()->can('projekt-pflegen', $projekt))
<details class="card"><summary>Projekt verwalten</summary>
@can('projekte_verwalten') @if(! $projekt->abgeschlossen())
<form method="post" action="{{ route('projekte.leitung', $projekt) }}" class="row" style="border:0">@csrf @method('PATCH')
 <label class="dim" for="pl">Projektleitung:</label><select id="pl" name="leitung_user_id" style="width:auto"><option value="">niemand</option>@foreach($nutzer as $n)<option value="{{ $n->id }}" @selected($projekt->leitung_user_id === $n->id)>{{ $n->name }}</option>@endforeach</select><button>Speichern</button>
 <span class="hint">Hat in diesem Projekt alle Rechte außer Bezahlen und Erstatten.</span></form>
@endif @endcan
@can('projekt-pflegen', $projekt)
<form method="post" action="{{ route('projekte.termin', $projekt) }}" class="row" style="border:0">@csrf @method('PATCH')
 <span class="dim">Termin verschieben:</span><input name="termin" type="date" value="{{ $projekt->termin->toDateString() }}" style="width:auto"><button>Speichern</button>
 <span class="hint">Alle Fälligkeiten rechnen neu.</span></form>
<form method="post" action="{{ route('projekte.details', $projekt) }}" class="row" style="border:0">@csrf @method('PATCH')
 <span class="dim">Ort und Zeitraum (für die Erklärungen):</span>
 <input name="beschreibung" type="text" value="{{ $projekt->beschreibung }}" style="flex:1" maxlength="500" placeholder="z. B. Theaterstadel, Berggasse 1 · 19.07.–28.07., Proben nach Probenplan"><button>Speichern</button></form>
@endcan
@if($darfAbschluss)<p><a class="btn" href="{{ route('abschluss.show', $projekt) }}">{{ $projekt->abgeschlossen() ? 'Abschluss ansehen' : 'Projektabschluss prüfen' }}</a></p>@endif
</details>
@endif
@endsection

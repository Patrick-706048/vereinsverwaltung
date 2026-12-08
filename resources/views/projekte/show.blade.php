@extends('layouts.app')
@section('titel', $projekt->name)
@section('inhalt')
<p class="hint"><a href="{{ route('projekte.index') }}">Projekte</a> › {{ $projekt->reihe->name }} › <b>{{ $projekt->name }}</b></p>
<h2>{{ $projekt->name }}</h2>
<x-hilfe k="projekt_show" />
<p class="dim">Termin <b>{{ $projekt->termin->translatedFormat('D, d. F Y') }}</b>
 · {{ $projekt->tageBisTermin() >= 0 ? 'noch '.$projekt->tageBisTermin().' Tage' : 'vorbei' }}
 · Projektleitung: <b>{{ $projekt->leitung?->name ?? 'niemand' }}</b></p>
@can('projekte_verwalten')
<form method="post" action="{{ route('projekte.leitung', $projekt) }}" class="row" style="border:0">@csrf @method('PATCH')
 <label class="dim" for="pl">Projektleitung:</label><select id="pl" name="leitung_user_id" style="width:auto"><option value="">niemand</option>@foreach($nutzer as $n)<option value="{{ $n->id }}" @selected($projekt->leitung_user_id === $n->id)>{{ $n->name }}</option>@endforeach</select><button>Speichern</button>
 <span class="hint">Hat in diesem Projekt alle Rechte außer Bezahlen und Erstatten.</span></form>
@endcan
@can('projekt-pflegen', $projekt)
<form method="post" action="{{ route('projekte.termin', $projekt) }}" class="row" style="border:0">@csrf @method('PATCH')
 <span class="dim">Termin verschieben:</span><input name="termin" type="date" value="{{ $projekt->termin->toDateString() }}" style="width:auto"><button>Speichern</button>
 <span class="hint">Alle Fälligkeiten rechnen neu.</span></form>
<form method="post" action="{{ route('projekte.details', $projekt) }}" class="row" style="border:0">@csrf @method('PATCH')
 <span class="dim">Ort und Zeitraum (für die Erklärungen):</span>
 <input name="beschreibung" type="text" value="{{ $projekt->beschreibung }}" style="flex:1" maxlength="500" placeholder="z. B. Theaterstadel, Berggasse 1 · 19.07.–28.07., Proben nach Probenplan"><button>Speichern</button></form>
@endcan
<div class="grid"><div class="card"><small class="dim">AUFGABEN</small>
 <div class="big">{{ $erledigt }} <span class="dim" style="font-size:16px">von {{ $gesamt }} erledigt</span></div>
 <div class="bar"><i style="width:{{ $gesamt ? round($erledigt / $gesamt * 100) : 0 }}%"></i></div></div></div>
@foreach($projekt->bereiche as $bereich)
 <div class="card"><header><h3>{{ $bereich->name }}</h3>
  @can('projekt-pflegen', $projekt)
  <form method="post" action="{{ route('bereiche.verantwortlich', $bereich) }}" class="row" style="border:0;padding:0">@csrf @method('PATCH')
   <select name="verantwortlich_user_id" style="width:auto"><option value="">ohne Verantwortliche</option>@foreach($nutzer as $n)<option value="{{ $n->id }}" @selected($bereich->verantwortlich_user_id === $n->id)>{{ $n->name }}</option>@endforeach</select><button>Setzen</button></form>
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
   @can('projekt-pflegen', $projekt)<x-aufgabe-aendern :aufgabe="$a" :aendern="route('aufgaben.aendern', $a)" :loeschen="route('aufgaben.loeschen', $a)" />@endcan
  @endforeach
  @can('projekt-pflegen', $projekt)
  <form method="post" action="{{ route('aufgaben.anlegen', $bereich) }}" class="row">@csrf
   <input class="t" name="titel" type="text" placeholder="Neue Aufgabe" required>
   <input name="tage_vor_termin" type="number" placeholder="Tage vor dem Termin" style="width:170px"><button>Hinzufügen</button></form>
  @endcan
 </div>
@endforeach
@can('projekt-pflegen', $projekt)
<form method="post" action="{{ route('bereiche.anlegen', $projekt) }}" class="card">@csrf
 <label class="f" for="bn">Neuer Verantwortungsbereich</label><div class="row" style="border:0"><input id="bn" name="name" type="text" required><button>Anlegen</button></div></form>
@endcan
@foreach($errors->all() as $e)<div class="err">{{ $e }}</div>@endforeach
@if($matrix !== null)
<div class="card"><header><h3>Nachweise der Beteiligten</h3>
 @can('projekt-nachweise-senden', $projekt)<span class="btn-gruppe">
  @foreach(\App\Enums\NachweisArt::cases() as $art)
   <form method="post" action="{{ route('nachweise.senden', $projekt) }}" onsubmit="return confirm('{{ $art->bezeichnung() }} jetzt per E-Mail an alle Beteiligten senden, die noch nicht gültig unterschrieben haben?')">@csrf<input type="hidden" name="art" value="{{ $art->value }}"><button @class(['primary' => $art->value === 'foto'])>{{ $art->bezeichnung() }} senden</button></form>
  @endforeach</span>@endcan</header>
 <x-hilfe k="projekt_nachweise" />
 @forelse($matrix as $z)
  <div class="row"><span class="t"><a href="{{ route('nachweise.person', $z['person']) }}"><b>{{ $z['person']->name }}</b></a> @if($z['person']->minderjaehrig())<span class="pill warn">minderjährig</span>@endif</span>
   @foreach(\App\Enums\NachweisArt::cases() as $art)
    @php($n = $z['stand'][$art->value])
    @php($st = $n?->status() ?? ($z['person']->braucht($art) ? 'fehlt' : 'nicht nötig'))
    <span class="nowrap">@if($n?->unterzeichnet_am && auth()->user()->can('projekt-nachweise-senden', $projekt))<a class="pill {{ ['unterschrieben'=>'ok','widerrufen'=>'bad','nicht erteilt'=>'info','offen'=>'warn','abgelaufen'=>'bad','fehlt'=>'dim','nicht nötig'=>'dim'][$st] }}" href="{{ route('nachweise.show', ['nachweis' => $n, 'projekt' => $projekt->id]) }}" title="Unterschrift ansehen">{{ ['sicherheit'=>'Sicherheit','foto'=>'Foto','hygiene'=>'Hygiene'][$art->value] }}: {{ $st }} ›</a>
    @else <span class="pill {{ ['unterschrieben'=>'ok','widerrufen'=>'bad','nicht erteilt'=>'info','offen'=>'warn','abgelaufen'=>'bad','fehlt'=>'dim','nicht nötig'=>'dim'][$st] }}">{{ ['sicherheit'=>'Sicherheit','foto'=>'Foto','hygiene'=>'Hygiene'][$art->value] }}: {{ $st }}</span> @endif
    @if($n && $n->dokument_pfad)@can('projekt-nachweise-senden', $projekt)<a class="btn" href="{{ route('nachweise.dokument', $n) }}" title="Dokument">PDF</a>@endcan
     @can('nachweise_senden')<form method="post" action="{{ route('nachweise.widerruf', $n) }}">@csrf @method('PATCH')<button title="Widerruf markieren oder zurücknehmen">{{ $n->widerrufen_am ? 'Widerruf aufheben' : 'Widerruf' }}</button></form>@endcan @endif
    @can('projekt-vor-ort', $projekt) @if($st !== 'unterschrieben' && $z['person']->braucht($art))<form method="post" action="{{ route('vorort.anlegen') }}">@csrf<input type="hidden" name="person_id" value="{{ $z['person']->id }}"><input type="hidden" name="art" value="{{ $art->value }}"><input type="hidden" name="projekt_id" value="{{ $projekt->id }}"><button title="Vor Ort unterschreiben lassen" style="padding:4px 10px">Vor Ort</button></form>@endif @endcan</span>
   @endforeach</div>
 @empty<p class="dim">Noch keine Beteiligten.</p>@endforelse
</div>
@endif
<div class="card"><header><h3>Beteiligte</h3></header>
 <x-hilfe k="projekt_beteiligte" />
 @forelse($projekt->beteiligte as $b)
  <div class="row"><span class="t">{{ $b->name }} <span class="dim">{{ $b->ist_mitglied ? 'Mitglied' : 'Gast' }}{{ $b->minderjaehrig() ? ', minderjährig' : '' }}</span></span>
   @can('projekt-pflegen', $projekt)<form method="post" action="{{ route('beteiligte.haken', [$projekt, $b]) }}" class="nowrap">@csrf @method('PATCH')
     <label><input type="checkbox" name="mitwirkung" value="1" @checked($b->mitwirkung) onchange="this.form.submit()"> Mitwirkung</label>
     <label><input type="checkbox" name="bewirtung" value="1" @checked($b->bewirtung) onchange="this.form.submit()"> Bewirtung</label>
     <noscript><button>Speichern</button></noscript></form>
   <form method="post" action="{{ route('beteiligte.weg', [$projekt, $b]) }}">@csrf @method('DELETE')<button>Entfernen</button></form>@endcan</div>
 @empty<p class="dim">Noch keine Beteiligten.</p>@endforelse
 @can('projekt-pflegen', $projekt)
 <form method="post" action="{{ route('beteiligte.hinzu', $projekt) }}" class="row">@csrf
  <select name="person_id" style="width:auto;flex:1">@foreach($personen->whereNotIn('id', $projekt->beteiligte->pluck('id')) as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select><button>Hinzufügen</button></form>
 @endcan
</div>
@endsection

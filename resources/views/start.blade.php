@extends('layouts.app')
@section('titel', 'Start')
@section('inhalt')
@php($zeit = now()->lokal()->hour < 11 ? 'Guten Morgen' : (now()->lokal()->hour < 18 ? 'Guten Tag' : 'Guten Abend'))
<div class="row" style="border:0;padding:0"><div class="t"><h2 style="margin:0">{{ $zeit }}, {{ explode(' ', auth()->user()->name)[0] }}</h2>
 <span class="dim">{{ now()->translatedFormat('l, d. F Y') }}</span></div>
 @if($laufende->count() > 1)
  <form method="get" class="row" style="border:0;padding:0"><select name="projekt" onchange="this.form.submit()" style="width:auto" aria-label="Projekt wählen">
   @foreach($laufende as $l)<option value="{{ $l->id }}" @selected($projekt && $projekt->id === $l->id)>{{ $l->name }} · {{ $l->termin->format('d.m.Y') }}</option>@endforeach</select></form>
 @endif</div>

<x-hilfe k="start" />
@if($stand)
 @php($tage = $projekt->tageBisTermin())
 @php($proz = $stand['gesamt'] ? round($stand['erledigt'] / $stand['gesamt'] * 100) : 0)
 <div class="card" style="padding:16px 18px;margin-top:14px">
  <div class="hero">
   <div><small class="dim">{{ strtoupper($projekt->reihe->name) }} · AKTIVES PROJEKT</small>
    <h2 style="margin:2px 0 4px"><a href="{{ route('projekte.show', $projekt) }}" style="color:inherit;text-decoration:none">{{ $projekt->name }}</a></h2>
    <span class="dim">{{ $projekt->termin->translatedFormat('l, d. F Y') }}</span></div>
   <div class="tage"><div class="big {{ $tage < 0 ? 'dim' : ($tage <= 14 ? 'warn' : 'ok') }}">{{ $tage >= 0 ? $tage : '–' }}</div><small class="dim">{{ $tage >= 0 ? 'Tage bis zum Termin' : 'Termin vorbei' }}</small></div>
  </div>
  <div class="bar" style="height:10px;margin-top:12px"><i style="width:{{ $proz }}%"></i></div>
  <div class="row" style="border:0;padding:8px 0 0;gap:8px">
   <span class="dim">{{ $stand['erledigt'] }} von {{ $stand['gesamt'] }} Aufgaben erledigt ({{ $proz }} %)</span>
   @if($stand['ueberfaellig'])<span class="pill bad">{{ $stand['ueberfaellig'] }} überfällig</span>@endif
   @if($stand['bald'])<span class="pill warn">{{ $stand['bald'] }} in den nächsten 7 Tagen</span>@endif
   @if($stand['ohne_verantwortliche'])<span class="pill warn">{{ $stand['ohne_verantwortliche'] }} {{ $stand['ohne_verantwortliche'] === 1 ? 'Bereich ohne Verantwortliche' : 'Bereiche ohne Verantwortliche' }}</span>@endif
   <span class="pill info">{{ $stand['beteiligte'] }} Beteiligte</span></div>
  @if($nachweise)
   <x-mehr titel="Stand der Nachweise im Projekt">
   <div class="grid" style="margin-top:10px">
    @foreach($nachweise as $n)
     @php($p2 = $n['gesamt'] ? round($n['ok'] / $n['gesamt'] * 100) : 0)
     <div class="card" style="margin:0;background:var(--bg)"><small class="dim">{{ strtoupper($n['art']->bezeichnung()) }}</small>
      <div class="big {{ $n['gesamt'] && $n['ok'] === $n['gesamt'] ? 'ok' : 'warn' }}" style="font-size:26px">{{ $n['ok'] }} <span class="dim" style="font-size:15px">von {{ $n['gesamt'] }}</span></div>
      <div class="bar"><i style="width:{{ $p2 }}%;{{ $p2 < 100 ? 'background:var(--amber)' : '' }}"></i></div>
      @if($n['offen'])<span class="hint">{{ $n['offen'] }} Link(s) unterwegs</span>@endif</div>
    @endforeach
   </div>
   </x-mehr>
  @endif
 </div>
@else
 <div class="card"><p class="dim">Es gibt noch kein Projekt. @can('projekte_verwalten')<a class="btn primary" href="{{ route('projekte.neu') }}">Projekt anlegen</a>@endcan</p></div>
@endif

<div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(320px,1fr));align-items:start;margin-top:4px">
 <div>
  <div class="card"><header><h3>Meine Aufgaben</h3><span class="pill {{ $meine->isEmpty() ? 'ok' : 'info' }}">{{ $meine->count() }} offen</span></header>
   <x-hilfe k="start_meine" />
   @forelse($meine as $a)
    @php($st = $a->status())
    <div class="row kompakt">
     @if(auth()->user()->can('projekt-pflegen', $a->bereich->projekt) || auth()->user()->can('aufgaben_bearbeiten'))
      <form method="post" action="{{ route('aufgaben.erledigt', $a) }}">@csrf @method('PATCH')<button title="Aufgabe als erledigt markieren" style="padding:5px 10px;font-size:13px">Erledigt</button></form>@endif
     <span class="t">{{ $a->titel }}<br><span class="hint">{{ $a->bereich->name }} · <a href="{{ route('projekte.show', $a->bereich->projekt) }}">{{ $a->bereich->projekt->name }}</a></span></span>
     @if($a->faelligkeit())<span class="dim">{{ $a->faelligkeit()->format('d.m.') }}</span>@endif
     <span class="pill {{ ['bald'=>'warn','ueberfaellig'=>'bad','offen'=>'info'][$st] ?? 'info' }}">{{ ['bald'=>'bald fällig','ueberfaellig'=>'überfällig','offen'=>'offen'][$st] ?? $st }}</span></div>
   @empty
    <p class="dim">Gerade ist nichts für dich offen. @if(! auth()->user()->can('projekte_verwalten'))Sobald dir ein Bereich zugeteilt wird, erscheinen die Aufgaben hier.@endif</p>
   @endforelse
  </div>
  @if($kompakt && $offenePersonen->isNotEmpty())
   <div class="card"><header><h3>Noch zu unterschreiben</h3><span class="pill warn">{{ $offenePersonen->count() }}</span></header>
    @foreach($offenePersonen->take(5) as $o)
     <div class="row"><span class="t"><b>{{ $o['person']->name }}</b><br><span class="hint">fehlt: {{ $o['fehlt'] }}</span></span>
      @can('projekt-vor-ort', $projekt)<a class="btn" href="{{ route('nachweise.person', $o['person']) }}">Vor Ort ›</a>@endcan</div>
    @endforeach
    <p style="margin:8px 0 0"><a class="btn" href="{{ route('projekte.show', $projekt) }}">{{ $offenePersonen->count() > 5 ? 'Alle '.$offenePersonen->count().' im Projekt' : 'Zum Projekt' }}</a></p></div>
  @endif
  @if($stand && $stand['naechste']->isNotEmpty())
   <details class="card"><summary>Als Nächstes im Projekt</summary>
    @foreach($stand['naechste'] as $a)
     <div class="row kompakt"><span class="t">{{ $a->titel }}<br><span class="hint">{{ $a->bereich->name }}{{ $a->bereich->verantwortlich ? ' · '.$a->bereich->verantwortlich->name : ' · ohne Verantwortliche' }}</span></span>
      @if($a->faelligkeit())<span class="dim">{{ $a->faelligkeit()->format('d.m.') }}</span>@endif
      <span class="pill {{ ['bald'=>'warn','ueberfaellig'=>'bad','offen'=>'info'][$a->status()] ?? 'info' }}">{{ ['bald'=>'bald','ueberfaellig'=>'überfällig','offen'=>'offen'][$a->status()] ?? '' }}</span></div>
    @endforeach<p><a class="btn" href="{{ route('projekte.show', $projekt) }}">Zum Projekt</a></p></details>
  @endif
 </div>
 <div>
  @php($offen = $gruppen['offen'])
  @php($ruhig = $gruppen['ruhig'])
  @if($kompakt)
   @php($zeilenAlle = $offen->flatMap(fn ($zl, $g) => $zl->map(fn ($r) => $r + ['gruppe' => $g]))->reject(fn ($r) => $r['gruppe'] === 'Nachweise' && $offenePersonen->isNotEmpty())->values())
   @if(empty($aktionen))
    <div class="card"><h3>Was ansteht</h3><p class="dim">Für dein Konto gibt es hier nichts weiter zu tun. Deine Aufgaben stehen unter „Meine Aufgaben“.</p></div>
   @else
   <div class="card"><header><h3>Was ansteht</h3><span class="pill {{ $zeilenAlle->isEmpty() ? 'ok' : ($zeilenAlle->contains('farbe', 'bad') ? 'bad' : ($zeilenAlle->contains('farbe', 'warn') ? 'warn' : 'info')) }}">{{ $zeilenAlle->count() }}</span></header>
    @forelse($zeilenAlle->take(5) as $z)
     <a class="row" href="{{ $z['link'] }}" style="color:inherit;text-decoration:none"><span class="t">{{ $z['titel'] }}<br><span class="hint">{{ $z['gruppe'] }}@if($z['hinweis']) · {{ $z['hinweis'] }}@endif</span></span><span class="pill {{ $z['farbe'] }}">{{ $z['n'] ?? '→' }}</span></a>
    @empty<p class="dim">Alles erledigt.</p>@endforelse
    @if($zeilenAlle->count() > 5)
     <details class="aendern"><summary>{{ $zeilenAlle->count() - 5 }} weitere Punkte</summary>
      @foreach($zeilenAlle->slice(5) as $z)<a class="row" href="{{ $z['link'] }}" style="color:inherit;text-decoration:none"><span class="t">{{ $z['titel'] }}<br><span class="hint">{{ $z['gruppe'] }}</span></span><span class="pill {{ $z['farbe'] }}">{{ $z['n'] ?? '→' }}</span></a>@endforeach</details>
    @endif
    @if($ruhig->isNotEmpty())<p class="hint" style="margin:8px 0 0">Nichts offen bei: {{ $ruhig->implode(', ') }}</p>@endif</div>
   @endif
  @else
  @foreach($offen as $gruppe => $zeilen)
   <div class="card"><header><h3>{{ $gruppe }}</h3><span class="pill {{ $zeilen->contains('farbe', 'bad') ? 'bad' : ($zeilen->contains('farbe', 'warn') ? 'warn' : 'info') }}">{{ $zeilen->count() }} {{ $zeilen->count() === 1 ? 'Punkt' : 'Punkte' }}</span></header>
    @foreach($zeilen as $z)
     <a class="row" href="{{ $z['link'] }}" style="color:inherit;text-decoration:none">
      <span class="t">{{ $z['titel'] }}@if($z['hinweis'])<br><span class="hint">{{ $z['hinweis'] }}</span>@endif</span>
      <span class="pill {{ $z['farbe'] }}">{{ $z['n'] ?? '→' }}</span></a>
    @endforeach</div>
  @endforeach
  @if(empty($aktionen))
   <div class="card"><h3>Was ansteht</h3><p class="dim">Für dein Konto gibt es hier nichts weiter zu tun. Deine Aufgaben stehen unter „Meine Aufgaben“.</p></div>
  @elseif($ruhig->isNotEmpty() || $offen->isEmpty())
   <div class="card"><header><h3>{{ $offen->isEmpty() ? 'Alles erledigt' : 'Nichts zu tun' }}</h3></header>
    <p class="dim" style="margin:0">@foreach($ruhig as $r)<span class="pill ok" style="margin:2px 4px 2px 0;display:inline-block">✓ {{ $r }}: nichts offen</span>@endforeach</p></div>
  @endif
  @endif
  @if($stand && $stand['bereiche']->isNotEmpty())
   <details class="card"><summary>Bereiche im Projekt</summary>
    @foreach($stand['bereiche'] as $b)
     @php($pb = $b['gesamt'] ? round($b['erledigt'] / $b['gesamt'] * 100) : 0)
     <div class="row"><span class="t">{{ $b['bereich']->name }}<br><span class="hint">{{ $b['bereich']->verantwortlich?->name ?? 'ohne Verantwortliche' }}</span></span>
      <span style="min-width:90px"><span class="dim">{{ $b['erledigt'] }}/{{ $b['gesamt'] }}</span><div class="bar"><i style="width:{{ $pb }}%"></i></div></span>
      @if($b['ueberfaellig'])<span class="pill bad">{{ $b['ueberfaellig'] }}</span>@endif</div>
    @endforeach</details>
  @endif
 </div>
</div>
@endsection

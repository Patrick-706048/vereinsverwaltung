@extends('layouts.app')
@section('titel', 'Personen')
@section('inhalt')
<h2>Personen</h2>
<x-hilfe k="personen" />
@php($beitritte = \App\Models\Beitrittsantrag::where('status', 'neu')->whereNotNull('bestaetigt_am')->count())
@php($kuendigungen = \App\Models\Kuendigung::where('status', 'neu')->count())
<p class="btn-gruppe"><a class="btn {{ $beitritte ? 'primary' : '' }}" href="{{ route('beitritte.index') }}">Beitritte{{ $beitritte ? ' ('.$beitritte.')' : '' }}</a>
 <a class="btn {{ $kuendigungen ? 'primary' : '' }}" href="{{ route('kuendigungen.index') }}">Kündigungen{{ $kuendigungen ? ' ('.$kuendigungen.')' : '' }}</a>
 @unless($kompakt)<a class="btn" href="{{ route('datenschutz.uebersicht') }}">Löschkonzept und Fristen</a>@endunless
 </p>
<form method="get" class="row" style="border:0"><input name="q" type="text" value="{{ $q }}" placeholder="Name suchen" style="max-width:300px"><button>Suchen</button></form>
<div class="card">
 @forelse($personen as $p)
  <div class="row"><a class="t" href="{{ route('nachweise.person', $p) }}">{{ $p->name }}</a>@if(! $p->empfaenger()) <span class="hint" title="Ohne E-Mail-Adresse: Nachweise nur vor Ort">(keine E-Mail)</span>@endif
   <span class="pill {{ $p->ist_mitglied ? 'ok' : 'info' }}">{{ $p->ist_mitglied ? 'Mitglied' : 'Gast' }}</span>
   @if($p->austritt_zum && $p->ist_mitglied)<span class="pill warn">Austritt zum {{ $p->austritt_zum->format('d.m.Y') }}</span>@endif
   @if($p->minderjaehrig())<span class="pill warn">minderjährig</span>@endif</div>
 @empty<p class="dim">Keine Personen.</p>@endforelse
</div>
<x-fenster id="neue-person" titel="Neue Person" knopf="+ Neue Person" :primaer="true" :offen="$errors->any()">
<form method="post" action="{{ route('personen.anlegen') }}" class="card">@csrf<h3>Neue Person</h3>@include('personen.formular')<p><button class="primary">Anlegen</button></p></form>
</x-fenster>
@endsection

@extends('layouts.app')
@section('titel', $person->name)
@section('inhalt')
<p class="hint">@if(session('vorort_projekt'))<a href="{{ route('projekte.show', session('vorort_projekt')) }}">‹ zum Projekt</a> @elsecan('mitglieder_verwalten')<a href="{{ route('personen.index') }}">‹ Personen</a> @else<a href="{{ route('start') }}">‹ Start</a>@endif</p>
<h2>{{ $person->name }} @if($person->minderjaehrig())<span class="pill warn">minderjährig</span>@endif</h2>
<x-hilfe k="person_nachweise" />
@if(! $person->geburtsdatum && collect($zeilen)->contains('vorOrt', true))<p class="warn">Kein Geburtsdatum hinterlegt. Ist die Person minderjährig, muss es vor dem Unterschreiben eingetragen werden. @can('mitglieder_verwalten')<a href="{{ route('personen.bearbeiten', $person) }}">Jetzt eintragen</a>@else Bitte den Vorstand darum.@endcan</p>@endif
@can('mitglieder_verwalten')
<x-mehr titel="Angaben" :karte="true"><p class="btn-gruppe" style="margin:0"><a class="btn" href="{{ route('personen.bearbeiten', $person) }}">Bearbeiten</a> <a class="btn" href="{{ route('datenschutz.person', $person) }}">Datenschutz: Auskunft und Löschen</a></p>
 <div class="row"><span class="t dim">E-Mail</span><span>{{ $person->email ?: 'fehlt' }}</span></div>
 <div class="row"><span class="t dim">Geburtsdatum</span><span>{{ $person->geburtsdatum?->format('d.m.Y') ?? 'fehlt' }}</span></div>
 <div class="row"><span class="t dim">Verein</span><span>{{ $person->ist_mitglied ? 'Mitglied' : 'Gast' }}</span></div>
 @if($person->minderjaehrig())<div class="row"><span class="t dim">Sorgeberechtigte</span><span>{{ $person->sorgeberechtigte_name ?: 'fehlt' }} {{ $person->sorgeberechtigte_email }}</span></div>@endif
</x-mehr>
@endcan
@foreach($errors->all() as $e)<div class="err">{{ $e }}</div>@endforeach
<div class="card"><h3>Unterweisungen und Erlaubnisse</h3>
 @foreach($zeilen as $z)
  <div class="row"><span class="t">{{ $z['titel'] }}</span>
   @if($z['ansehen'])<a class="pill {{ $z['status'] === 'unterschrieben' ? 'ok' : 'bad' }}" href="{{ route('nachweise.show', $z['n']) }}">{{ $z['status'] }} ›</a>
   @else<span class="pill {{ ['unterschrieben'=>'ok','widerrufen'=>'bad','nicht erteilt'=>'info','offen'=>'warn','abgelaufen'=>'bad','fehlt'=>'dim','nicht nötig'=>'dim'][$z['status']] }}">{{ $z['status'] }}</span>@endif
   @if($z['vorOrt'])<form method="post" action="{{ route('vorort.anlegen') }}">@csrf
     <input type="hidden" name="person_id" value="{{ $person->id }}"><input type="hidden" name="art" value="{{ $z['art']->value }}"><input type="hidden" name="vom_blatt" value="1">
     @if($z['projekt'])<input type="hidden" name="projekt_id" value="{{ $z['projekt']->id }}">@else<input type="hidden" name="jahr" value="{{ $z['jahr'] }}">@endif
     <button class="{{ $z['status'] === 'nicht erteilt' ? '' : 'primary' }}">{{ $z['status'] === 'nicht erteilt' ? 'Neu fragen' : 'Vor Ort' }}</button></form>@endif
   @if($z['ansehen'] && $z['n']->dokument_pfad)<a class="btn" href="{{ route('nachweise.dokument', $z['n']) }}">PDF</a>
    @can('nachweise_senden')<form method="post" action="{{ route('nachweise.widerruf', $z['n']) }}" onsubmit="return confirm('{{ $z['n']->widerrufen_am ? 'Widerruf wieder aufheben?' : 'Widerruf für diese Erklärung eintragen?' }}')">@csrf @method('PATCH')<button>{{ $z['n']->widerrufen_am ? 'Widerruf aufheben' : 'Widerruf' }}</button></form>@endcan @endif</div>
 @endforeach
</div>
@endsection

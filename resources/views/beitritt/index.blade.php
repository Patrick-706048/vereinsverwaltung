@extends('layouts.app')
@section('titel', 'Beitrittsanträge')
@section('inhalt')
<h2>Beitrittsanträge</h2>
<x-hilfe k="beitritte" />
<p><a class="btn" href="{{ route('willkommen.zeigen') }}">Willkommensmail bearbeiten</a></p>
<p class="dim">Öffentlicher Link für die Website: <code>{{ route('beitritt.formular') }}</code></p>
<div class="card"><header><h3>Zu entscheiden</h3></header>
 @forelse($offen as $a)
  <div class="row"><span class="t"><b>{{ $a->name }}</b> <span class="pill info">{{ $a->mitgliedsart() }}</span> · {{ $a->email }}<br><span class="dim">{{ $a->strasse }} {{ $a->plz }} {{ $a->ort }} · geboren {{ $a->geburtsdatum->format('d.m.Y') }}{{ $a->minderjaehrig() ? ' · minderjährig, Sorgeberechtigte: '.$a->sorgeberechtigte_name.' ('.$a->sorgeberechtigte_email.')' : '' }}</span>
   @if($a->bemerkung)<br><span class="dim">„{{ $a->bemerkung }}“</span>@endif
   @foreach($doppelt[$a->id] ?? [] as $d)<br><span class="warn">⚠ {{ $d }}</span>@endforeach</span>
   <form method="post" action="{{ route('beitritte.entscheiden', $a) }}" onsubmit="return confirm('{{ $a->name }} jetzt aufnehmen? Die Person steht danach unter Personen und bekommt sofort die Willkommensmail.')">@csrf<input type="hidden" name="entscheidung" value="angenommen"><button class="primary">Aufnehmen</button></form>
   <form method="post" action="{{ route('beitritte.entscheiden', $a) }}" onsubmit="return confirm('Antrag von {{ $a->name }} ablehnen? Die Person bekommt eine E-Mail.')">@csrf<input type="hidden" name="entscheidung" value="abgelehnt"><button>Ablehnen</button></form></div>
 @empty<p class="dim">Keine offenen Anträge.</p>@endforelse
</div>
<div class="card"><header><h3>Zuletzt entschieden</h3></header>
 @forelse($erledigt as $a)<div class="row"><span class="t">{{ $a->name }} <span class="hint">{{ $a->email }}</span></span><span class="pill {{ $a->status === 'angenommen' ? 'ok' : 'bad' }}">{{ $a->status }}</span><span class="dim">{{ $a->bearbeitet_am?->format('d.m.Y') }}</span></div>@empty<p class="dim">Noch nichts.</p>@endforelse
</div>
@endsection

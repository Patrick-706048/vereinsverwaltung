@extends('layouts.app')
@section('titel', 'Abschluss '.$projekt->name)
@section('inhalt')
<p class="hint"><a href="{{ route('projekte.show', $projekt) }}">‹ {{ $projekt->name }}</a></p>
<h2>Projektabschluss</h2>
<x-hilfe k="abschluss" />
@php($zu = $projekt->abgeschlossen())
@if(! $zu)
<form method="post" action="{{ route('abschluss.speichern', $projekt) }}" onsubmit="return confirm('Projekt jetzt abschließen? Danach ist es gesperrt.')">@csrf
 @foreach($punkte as $p)
  <div class="card"><header><h3>{{ $p['titel'] }}</h3><span class="pill {{ ! $p['offen'] ? 'ok' : ($p['muss'] ? 'bad' : 'warn') }}">{{ ! $p['offen'] ? 'in Ordnung' : count($p['offen']).' offen' }}</span></header>
   @if($p['offen'])<p class="dim" style="margin:4px 0">{{ implode(', ', $p['offen']) }}</p>
    @if($p['muss'])@can('projekte_verwalten')<label class="f" for="g-{{ $p['key'] }}">Trotzdem abschließen, weil …</label><input id="g-{{ $p['key'] }}" name="gruende[{{ $p['key'] }}]" type="text" maxlength="300" value="{{ old('gruende.'.$p['key']) }}">@endcan @endif
   @endif</div>
 @endforeach
 @foreach($errors->all() as $e)<div class="err">{{ $e }}</div>@endforeach
 @can('projekte_verwalten')<p><button class="primary">Projekt abschließen</button></p>@else<p class="hint">Abschließen kann, wer Projekte verwaltet.</p>@endcan
</form>
@else
 <div class="card"><p class="ok">Dieses Projekt ist abgeschlossen.</p>
  @can('projekte_verwalten')<form method="post" action="{{ route('abschluss.oeffnen', $projekt) }}" class="row">@csrf<input class="t" name="grund" type="text" placeholder="Grund für das Wiederöffnen" required maxlength="300"><button>Wieder öffnen</button></form>@endcan</div>
@endif
@can('projekte_verwalten') @if($abschluesse->isNotEmpty())
<div class="card"><h3>Abgelegte Berichte</h3>
 @foreach($abschluesse as $a)<div class="row"><span class="t">{{ $a->created_at->lokal()->format('d.m.Y H:i') }} · {{ $a->user?->name }}@if($a->wieder_geoeffnet_am)<br><span class="hint">wieder geöffnet: {{ $a->wieder_geoeffnet_grund }}</span>@endif<br><span class="hint">SHA-256: {{ $a->bericht_sha256 }}</span></span>
  @if($a->bericht_pfad)<a class="btn" href="{{ route('abschluss.bericht', $a) }}">PDF</a>@endif</div>@endforeach
</div>
@endif @endcan
@endsection

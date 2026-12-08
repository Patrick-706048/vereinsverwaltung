@extends('layouts.app')
@section('titel', 'Unterschrift')
@section('inhalt')
<div style="max-width:560px;margin:0 auto">
 <p class="hint">@if($zurueck)<a href="{{ route('projekte.show', $zurueck) }}">‹ {{ $zurueck->name }}</a>@else<a href="{{ route('nachweise.uebersicht') }}">‹ Nachweise</a>@endif</p>
 <h2>{{ $n->artEnum()->bezeichnung() }}</h2>
 <div class="card">
  <div class="row" style="border:0"><span class="t dim">Für</span><b>{{ $n->person->name }}</b></div>
  <div class="row"><span class="t dim">Name bei der Unterschrift</span><span>{{ $n->unterzeichner_name }}{{ $n->sorgeberechtigt ? ' (sorgeberechtigt)' : '' }}</span></div>
  <div class="row"><span class="t dim">Unterschrieben am</span><span>{{ $n->unterzeichnet_am->lokal()->format('d.m.Y H:i') }}</span></div>
  <div class="row"><span class="t dim">Weg</span><span>{{ $n->weg === 'vor_ort' ? 'vor Ort'.($erfasstVon ? ', erfasst von '.$erfasstVon : '') : 'persönlicher Link' }}</span></div>
  <div class="row"><span class="t dim">{{ $n->projekt ? 'Projekt' : 'Jahr' }}</span><span>{{ $n->projekt?->name ?? $n->jahr }}</span></div>
  @if($n->widerrufen_am)<p class="bad">Widerrufen am {{ $n->widerrufen_am->format('d.m.Y') }}</p>@endif
  @if($bild)<img src="{{ $bild }}" alt="Unterschrift" style="display:block;width:100%;background:#f4f5f8;border-radius:12px;margin-top:10px">@endif
  @if($n->dokument_pfad)<p><a class="btn" href="{{ route('nachweise.dokument', $n) }}">Dokument als PDF</a></p>@endif
 </div>
 <details class="card"><summary><b>Unterschriebener Text</b> (Fassung {{ $n->text->version }})</summary><p style="white-space:pre-wrap">{{ $n->text_gerendert ?? $n->text->text }}</p></details>
 @can('nachweise_senden')
 <div class="card"><h3>Unterschrift entfernen</h3>
  <p class="hint">Nur wenn sie falsch erfasst wurde, zum Beispiel für die falsche Person. Unterschrift und Dokument werden endgültig gelöscht, der Nachweis fehlt danach wieder. Vermerkt wird, wer wann warum entfernt hat. Eine bereits verschickte E-Mail lässt sich nicht zurückholen. Will jemand eine Erlaubnis zurückziehen, ist das ein Widerruf, kein Entfernen.</p>
  @foreach($errors->all() as $e)<div class="err">{{ $e }}</div>@endforeach
  <form method="post" action="{{ route('nachweise.entfernen', $n) }}" class="row" style="border:0" onsubmit="return confirm('Diese Unterschrift endgültig entfernen?')">@csrf @method('DELETE')
   @if($zurueck)<input type="hidden" name="projekt" value="{{ $zurueck->id }}">@endif
   <input class="t" name="grund" type="text" required maxlength="200" placeholder="Grund, z. B. falsche Person"><button>Entfernen</button></form>
 </div>
 @endcan
</div>
@endsection

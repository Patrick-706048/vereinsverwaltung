@extends('layouts.app')
@section('titel', $b->titel)
@section('inhalt')
<p class="hint"><a href="{{ route('belege.index') }}">Belege</a> › <b>{{ $b->titel }}</b></p>
<h2>{{ $b->titel }} <span class="pill {{ $b->storniert_am ? 'bad' : $b->statusEnum()->farbe() }}">{{ $b->storniert_am ? 'storniert' : $b->statusEnum()->bezeichnung() }}</span></h2>
<div class="card">
 <div class="row" style="border:0"><span class="t dim">Betrag</span><b style="font-size:20px">{{ $b->betrag() }}</b></div>
 <div class="row"><span class="t dim">Lieferant</span><span>{{ $b->lieferant ?: '–' }}</span></div>
 <div class="row"><span class="t dim">Rechnungsdatum / Nummer</span><span>{{ $b->rechnungsdatum->format('d.m.Y') }} {{ $b->rechnungsnummer ? '· '.$b->rechnungsnummer : '' }}</span></div>
 @if($b->faelligkeit)<div class="row"><span class="t dim">Fällig</span><span>{{ $b->faelligkeit->format('d.m.Y') }}</span></div>@endif
 @if($b->iban)<div class="row"><span class="t dim">IBAN (aus E-Rechnung)</span><span>{{ $b->iban }}</span></div>@endif
 <div class="row"><span class="t dim">Eingereicht von</span><span>{{ $b->einreicher->name }}</span></div>
 @if($b->projekt)<div class="row"><span class="t dim">Projekt</span><span>{{ $b->projekt->name }}</span></div>@endif
 <div class="row"><span class="t dim">{{ $b->e_rechnung && $b->lesekopie_pfad ? 'Original (rechtsverbindlich)' : 'Datei' }}</span><a class="btn" href="{{ route('belege.datei', $b) }}">{{ $b->datei_name }}</a>@if($b->e_rechnung)<span class="pill ok">E-Rechnung</span>@endif</div>
 <div class="hint">SHA-256: {{ $b->datei_sha256 }}</div>
 @if($b->lesekopie_pfad)<div class="row"><span class="t dim">Lesbare Kopie</span><a class="btn" href="{{ route('belege.lesekopie', $b) }}">{{ $b->lesekopie_name }}</a></div><div class="hint">SHA-256: {{ $b->lesekopie_sha256 }}</div>@endif
 @if($b->storniert_am)<p class="bad">Storniert am {{ $b->storniert_am->format('d.m.Y') }}: {{ $b->storno_grund }}</p>@endif
</div>
@if($aenderbar)
<details class="card" @if($errors->has('betrag') || $errors->has('titel')) open @endif><summary>Angaben korrigieren</summary>
 <form method="post" action="{{ route('belege.aendern', $b) }}">@csrf @method('PUT')
  <label class="f" for="bt">Zweck</label><input id="bt" name="titel" type="text" value="{{ old('titel', $b->titel) }}" required>
  <label class="f" for="bl">Lieferant</label><input id="bl" name="lieferant" type="text" value="{{ old('lieferant', $b->lieferant) }}">
  <label class="f" for="bp">Projekt</label><select id="bp" name="projekt_id"><option value="">ohne Projekt</option>@foreach($projekte as $pr)<option value="{{ $pr->id }}" @selected($b->projekt_id === $pr->id)>{{ $pr->name }}</option>@endforeach</select>
  @if($betragAenderbar)
   <label class="f" for="bb">Betrag in Euro</label><input id="bb" name="betrag" type="text" inputmode="decimal" value="{{ old('betrag', number_format($b->betrag_cent / 100, 2, ',', '')) }}">
   <label class="f" for="bd">Rechnungsdatum</label><input id="bd" name="rechnungsdatum" type="date" value="{{ old('rechnungsdatum', $b->rechnungsdatum->toDateString()) }}">
  @else<p class="hint">Betrag und Datum bleiben fest (schon bezahlt oder E-Rechnung). Bei Fehlern stornieren und neu hochladen.</p>@endif
  @foreach($errors->all() as $e)<div class="err">{{ $e }}</div>@endforeach
  <p><button>Speichern</button></p></form>
 <p class="hint">Jede Änderung steht unten im Verlauf. Die Datei selbst bleibt unverändert.</p></details>
@endif
@if($b->e_rechnung && $b->rechnungsdetails)
 @php($d = $b->rechnungsdetails)
 <div class="card"><h3>Inhalt der E-Rechnung</h3><p class="hint">Aus dem Original gelesen. Maßgeblich bleibt die XML-Datei.</p>
  @if(! empty($d['kaeufer']))<div class="row"><span class="t dim">Rechnung an</span><span>{{ $d['kaeufer'] }}</span></div>@endif
  @foreach($d['positionen'] ?? [] as $pos)
   <div class="row"><span class="t">{{ $pos['name'] ?: 'Position' }}<br><span class="hint">{{ $pos['menge'] }} × {{ isset($pos['einzel_cent']) ? number_format($pos['einzel_cent'] / 100, 2, ',', '.').' €' : '' }}</span></span>
    <b>{{ isset($pos['summe_cent']) ? number_format($pos['summe_cent'] / 100, 2, ',', '.').' €' : '' }}</b></div>
  @endforeach
  @if(isset($d['netto_cent']))<div class="row"><span class="t dim">Netto</span><span>{{ number_format($d['netto_cent'] / 100, 2, ',', '.') }} €</span></div>@endif
  @foreach($d['steuern'] ?? [] as $st)<div class="row"><span class="t dim">Umsatzsteuer {{ $st['satz'] }} %</span><span>{{ isset($st['betrag_cent']) ? number_format($st['betrag_cent'] / 100, 2, ',', '.').' €' : '' }}</span></div>@endforeach
  @if(isset($d['brutto_cent']))<div class="row"><span class="t dim">Gesamt</span><b>{{ number_format($d['brutto_cent'] / 100, 2, ',', '.') }} €</b></div>@endif
  @if(! empty($d['verwendungszweck']))<div class="row"><span class="t dim">Zahlungsreferenz</span><span>{{ $d['verwendungszweck'] }}</span></div>@endif
 </div>
@endif
@if(! $b->storniert_am && ($kasse || ($b->eingereicht_von_user_id === auth()->id() && $b->status === 'unbezahlt')))
<div class="card"><h3>Status ändern</h3>
 <x-hilfe k="belege_show" />
 <div class="row" style="border:0">
  @if($b->status === 'unbezahlt')
   <form method="post" action="{{ route('belege.status', $b) }}">@csrf @method('PATCH')<input type="hidden" name="aktion" value="privat_gezahlt"><button>Als privat gezahlt markieren</button></form>
   @if($kasse)<form method="post" action="{{ route('belege.status', $b) }}">@csrf @method('PATCH')<input type="hidden" name="aktion" value="vom_verein_bezahlt"><button class="primary">Als vom Verein bezahlt markieren</button></form>@endif
  @endif
  @if($kasse && $b->status === 'privat_gezahlt')
   @if($b->eingereicht_von_user_id === auth()->id())
    <button disabled title="Eigene Auslagen erstattet eine andere Person mit dieser Funktion">An mich erstatten (nicht möglich)</button><span class="hint">Eigene Auslagen erstattet immer eine andere Person mit der Funktion „Belege erstatten“ (Vier-Augen-Prinzip).</span>
   @else
    <form method="post" action="{{ route('belege.status', $b) }}" onsubmit="return confirm('Als an {{ $b->einreicher->name }} erstattet markieren? Die Überweisung machst du selbst bei der Bank.')">@csrf @method('PATCH')<input type="hidden" name="aktion" value="erstattet"><button class="primary">An {{ $b->einreicher->name }} erstattet, markieren</button></form>
   @endif
  @endif
  @if($b->status === 'vom_verein_bezahlt' || $b->status === 'erstattet')<span class="dim">Erledigt.</span>@endif
 </div>
 @foreach($errors->all() as $e)<div class="err">{{ $e }}</div>@endforeach
 @if($kasse)
 <form method="post" action="{{ route('belege.storno', $b) }}" class="row" onsubmit="return confirm('Beleg wirklich stornieren? Er bleibt zur Nachvollziehbarkeit sichtbar, kann aber nicht mehr bezahlt oder erstattet werden.')">@csrf<input class="t" name="grund" type="text" placeholder="Grund für die Stornierung" required><button>Stornieren</button></form>
 @endif
</div>
@endif
<div class="card"><h3>Verlauf</h3>
 @foreach($b->protokoll as $p)
  <div class="row"><span class="dim">{{ $p->created_at->lokal()->format('d.m.Y H:i') }}</span><span class="t">{{ $p->beschreibung() }}</span><span class="dim">{{ $p->user?->name }}</span></div>
 @endforeach</div>
@endsection

@extends('layouts.app')
@section('titel', 'Kündigungen')
@section('inhalt')
<h2>Kündigungen</h2>
<x-hilfe k="kuendigungen" />
<p class="dim">Öffentlicher Link für die Website: <code>{{ route('kuendigung.formular') }}</code>. Der Eingang gilt ab der Bestätigung per Mail.</p>
@foreach($errors->all() as $e)<div class="err">{{ $e }}</div>@endforeach
<div class="card"><header><h3>Zu entscheiden</h3></header>
 @forelse($offen as $k)
  @php($treffer = $k->vorschlaege())
  <div class="card" style="background:var(--bg)"><b>{{ $k->name }}</b> · {{ $k->email }} · @if($k->bestaetigt_am)eingegangen {{ $k->bestaetigt_am->lokal()->format('d.m.Y H:i') }}@else<span class="pill warn">E-Mail nicht bestätigt</span> abgeschickt {{ $k->created_at->lokal()->format('d.m.Y H:i') }}@endif
   @unless($k->bestaetigt_am)<div class="warn">Der Absender hat den Link in der Bestätigungsmail noch nicht angeklickt. Kündigungen werden nie automatisch gelöscht. Bitte Identität klären (z. B. kurz anrufen), dann entscheiden. Als Eingang gilt hier der Tag des Absendens.</div>@endunless
   @if($k->wunschdatum)<div class="dim">Wunschdatum: {{ $k->wunschdatum->format('d.m.Y') }}</div>@endif
   @if($k->grund)<div class="dim">„{{ $k->grund }}“</div>@endif
   <form method="post" action="{{ route('kuendigungen.entscheiden', $k) }}" class="row" style="border:0">@csrf
    <label class="dim" for="p{{ $k->id }}">Welche Person kündigt?</label><select id="p{{ $k->id }}" name="person_id" style="width:auto;flex:1">@forelse($treffer as $p)<option value="{{ $p->id }}">{{ $p->name }} ({{ $p->email ?: 'ohne E-Mail' }})</option>@empty<option value="">keine passende Person gefunden</option>@endforelse</select>
    <label class="dim" for="a{{ $k->id }}">Austritt zum</label><input id="a{{ $k->id }}" type="date" name="austritt_zum" value="{{ $k->vorschlagAustritt()->toDateString() }}" style="width:auto" title="Austritt zum">
    <button class="primary" name="entscheidung" value="bestaetigt" onclick="return confirm('Kündigung jetzt bestätigen? Der Antragsteller bekommt sofort eine E-Mail mit dem Austrittsdatum.')">Bestätigen</button>
    <button name="entscheidung" value="abgelehnt" title="nicht zuordenbar" onclick="return confirm('Nicht entscheiden, sondern den Antragsteller per E-Mail um Rückfrage bitten?')">Rückfrage</button></form>
   <p class="hint">@if($k->wunschdatum && $k->wunschdatum->toDateString() !== $k->vorschlagAustritt()->toDateString())Gewünscht war der {{ $k->wunschdatum->format('d.m.Y') }}. Das ist nach der Satzung nicht möglich (Quartalsende, 3 Monate Frist), deshalb steht der nächste mögliche Termin im Feld. @endif Vorschlag nach Satzung: frühestens {{ $k->fruehesterAustritt()->format('d.m.Y') }} ({{ config('verein.kuendigung_frist_monate') }} Monate Frist{{ config('verein.austritt_nur_zum_quartalsende') ? ', nur zum Quartalsende' : '' }}). Der Vorstand entscheidet. Die Satzung verlangt Schriftform (siehe Hinweis in den Datenschutz- und Satzungsfragen).</p></div>
 @empty<p class="dim">Keine offenen Kündigungen.</p>@endforelse
</div>
<div class="card"><header><h3>Zuletzt entschieden</h3></header>
 @forelse($erledigt as $k)<div class="row"><span class="t">{{ $k->name }} <span class="hint">{{ $k->email }}</span></span><span class="pill {{ $k->status === 'bestaetigt' ? 'ok' : 'warn' }}">{{ $k->status === 'bestaetigt' ? 'Austritt zum '.$k->austritt_zum->format('d.m.Y') : 'Rückfrage' }}</span></div>@empty<p class="dim">Noch nichts.</p>@endforelse
</div>
@endsection

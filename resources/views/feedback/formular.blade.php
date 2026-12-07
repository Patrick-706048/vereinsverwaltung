@extends('layouts.app')
@section('titel', 'Rückmeldung')
@section('inhalt')
<div style="max-width:640px"><h2>Rückmeldung geben</h2>
<x-hilfe k="feedback" />
 <p class="dim">Etwas funktioniert nicht, fehlt oder ist unklar? Schreib es kurz auf. Fehler werden regelmäßig geprüft und, wo möglich, behoben. Neue Funktionen entscheidet der Vorstand.</p>
 <form method="post" action="{{ route('feedback.speichern') }}" class="card">@csrf
  <input type="hidden" name="seite" value="{{ $seite }}">
  <label class="f" for="art">Worum geht es?</label>
  <select id="art" name="art">@foreach(\App\Models\Feedback::ARTEN as $k => $t)<option value="{{ $k }}" @selected(old('art') === $k)>{{ $t }}</option>@endforeach</select>
  <label class="f" for="text">Beschreibung (mindestens 10 Zeichen)</label>
  <textarea id="text" name="text" rows="6" maxlength="{{ config('feedback.max_zeichen') }}" required style="width:100%;background:var(--bg);color:var(--text);border:1px solid var(--line);border-radius:8px;padding:9px;font:inherit">{{ old('text') }}</textarea>
  <p class="hint">Bitte keine Passwörter, Zugangsdaten oder personenbezogenen Daten anderer eintragen. @if($seite)Betrifft die Seite <code>{{ $seite }}</code>.@endif</p>
  @foreach($errors->all() as $e)<div class="err">{{ $e }}</div>@endforeach
  <p><button class="primary">Absenden</button></p></form>
 <div class="card"><h3>Meine Rückmeldungen</h3>
  @forelse($meine as $f)
   <div class="row kompakt"><span class="t">{{ \Illuminate\Support\Str::limit($f->text, 140) }}<br><span class="hint">{{ \App\Models\Feedback::ARTEN[$f->art] }} · {{ $f->created_at->format('d.m.Y') }}</span>
    @if($f->antwort)<br><span class="ok">Antwort: {{ $f->antwort }}</span>@endif</span>
    <span class="pill {{ in_array($f->status, ['behoben_test','erledigt','freigegeben']) ? 'ok' : (in_array($f->status, ['abgelehnt']) ? 'bad' : 'info') }}">{{ \App\Models\Feedback::STATUS[$f->status] }}</span></div>
  @empty<p class="dim">Noch keine.</p>@endforelse</div></div>
@endsection

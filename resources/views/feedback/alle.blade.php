@extends('layouts.app')
@section('titel', 'Rückmeldungen')
@section('inhalt')
<h2>Rückmeldungen</h2>
<x-hilfe k="feedback_alle" />
<p class="dim">Die Texte stammen von Nutzern und werden nur angezeigt, nie ausgeführt. Fehler werden automatisch geprüft und in der Testumgebung behoben. <b>Neue Funktionen setzt die Prüfung nur um, wenn du sie hier freigibst.</b></p>
<p class="btn-gruppe"><a class="btn {{ $status === '' ? 'primary' : '' }}" href="{{ route('feedback.alle') }}">alle</a>
 @foreach(\App\Models\Feedback::STATUS as $k => $t)<a class="btn {{ $status === $k ? 'primary' : '' }}" href="{{ route('feedback.alle', ['status' => $k]) }}">{{ $t }} ({{ $zaehler[$k] ?? 0 }})</a>@endforeach</p>
@forelse($liste as $f)
 <div class="card"><header><h3>{{ \App\Models\Feedback::ARTEN[$f->art] }} <span class="dim">von {{ $f->user?->name ?? 'unbekannt' }}, {{ $f->created_at->lokal()->format('d.m.Y H:i') }}{{ $f->seite ? ' · '.$f->seite : '' }}</span></h3>
  <span class="pill {{ $f->status === 'verdaechtig' ? 'bad' : (in_array($f->status, ['zur_freigabe']) ? 'warn' : (in_array($f->status, ['behoben_test','erledigt','freigegeben']) ? 'ok' : 'info')) }}">{{ \App\Models\Feedback::STATUS[$f->status] }}</span></header>
  <p style="white-space:pre-wrap;margin:6px 0">{{ $f->text }}</p>
  @if($f->status === 'verdaechtig')<div class="warn">Der Text enthält Formulierungen, die wie eine Anweisung an ein Computersystem oder wie ein Angriff aussehen können. Er wird nicht automatisch bearbeitet. Bitte lesen und entscheiden.
   <form method="post" action="{{ route('feedback.unbedenklich', $f) }}" style="margin-top:6px">@csrf<button>Ist harmlos, normal bearbeiten</button></form></div>@endif
  @if($f->vorschlag)<div class="card" style="background:var(--bg)"><b>Vorschlag der Prüfung</b><p style="white-space:pre-wrap;margin:6px 0">{{ $f->vorschlag }}</p>
   @if($f->status === 'zur_freigabe')<form method="post" action="{{ route('feedback.entscheiden', $f) }}" class="btn-gruppe">@csrf<button class="primary" name="entscheidung" value="freigegeben">Freigeben</button><button name="entscheidung" value="abgelehnt">Ablehnen</button></form>@endif</div>@endif
  @if($f->antwort)<p class="ok">Antwort an den Absender: {{ $f->antwort }}</p>@endif
  @if($f->commit)<p class="hint">Änderung <code>{{ $f->commit }}</code> in der Testumgebung</p>@endif
  @if(! in_array($f->status, ['erledigt','abgelehnt','verdaechtig']))<form method="post" action="{{ route('feedback.entscheiden', $f) }}">@csrf<button name="entscheidung" value="erledigt" class="dim">Als erledigt markieren</button></form>@endif
 </div>
@empty<p class="dim">Keine Rückmeldungen.</p>@endforelse
@endsection

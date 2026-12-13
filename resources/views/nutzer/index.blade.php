@extends('layouts.app')
@section('titel', 'Nutzer und Rechte')
@section('inhalt')
<h2>Nutzer und Rechte</h2>
<x-hilfe k="nutzer" />
<p class="dim">Login haben nur Personen mit Aufgaben im Verein. Jede Funktion lässt sich je Person an- und abwählen.</p>
@if(session('neues_passwort'))
 <div class="card"><b class="warn">Einmaliges Passwort für {{ session('neues_passwort.name') }}:</b>
  <pre style="font-size:18px;margin:8px 0">{{ session('neues_passwort.passwort') }}</pre>
  <span class="hint">Wird nur jetzt angezeigt. Persönlich weitergeben. Beim ersten Anmelden muss ein eigenes Passwort gesetzt werden.</span></div>
@endif
@foreach($errors->all() as $e)<div class="err">{{ $e }}</div>@endforeach
<details class="card" @if(session()->has('person_abfrage') || old('email')) open @endif><summary>+ Neuer Nutzer</summary>
<form method="post" action="{{ route('nutzer.anlegen') }}" id="neu">@csrf

 <label class="f" for="nn">Name</label><input id="nn" name="name" type="text" value="{{ old('name') }}" required>
 <label class="f" for="ne">E-Mail</label><input id="ne" name="email" type="email" value="{{ old('email') }}" required>
 @if(session()->has('person_abfrage'))
  @php($passend = $frei->whereIn('id', session('person_abfrage')))
  <p class="warn"><b>Noch nicht angelegt.</b> {{ $passend->isEmpty() ? 'Keine passende Person gefunden.' : 'Es gibt ähnliche Personen.' }} Mit welcher Person gehört dieser Nutzer zusammen?</p>
  <label class="f" for="pw">Person</label><select id="pw" name="person_wahl" required><option value="">bitte wählen</option>
   @if($passend->isNotEmpty())<optgroup label="Passend">@foreach($passend as $p)<option value="{{ $p->id }}">{{ $p->name }}{{ $p->email ? ' ('.$p->email.')' : '' }}</option>@endforeach</optgroup>@endif
   <optgroup label="Sonst"><option value="neu">neue Person anlegen</option><option value="ohne">ohne Verknüpfung</option></optgroup>
   <optgroup label="Alle freien Personen">@foreach($frei->whereNotIn('id', session('person_abfrage')) as $p)<option value="{{ $p->id }}">{{ $p->name }}{{ $p->email ? ' ('.$p->email.')' : '' }}</option>@endforeach</optgroup></select>
 @endif
 <p><button class="primary">Anlegen</button></p></form></details>
@foreach($nutzer as $n)
 <details class="card"><summary>{{ $n->name }} <span class="dim">{{ $n->email }}</span> @unless($n->aktiv)<span class="pill bad">gesperrt</span>@endunless @unless($n->totp_bestaetigt_am)<span class="pill warn">ohne Zwei-Faktor</span>@endunless</summary>
  @if($n->person)
   <form method="post" action="{{ route('nutzer.person', $n) }}" class="row">@csrf @method('PATCH')<input type="hidden" name="person_wahl" value="ohne">
    <span class="t">Person: {{ $n->person->name }}</span><button onclick="return confirm('Verknüpfung wirklich lösen?')">Verknüpfung lösen</button></form>
  @else
   <form method="post" action="{{ route('nutzer.person', $n) }}" class="row">@csrf @method('PATCH')
    <span class="dim">Keine Person verknüpft:</span>
    <select name="person_wahl" required style="width:auto"><option value="">bitte wählen</option><option value="neu">neue Person anlegen</option>
     @foreach($frei as $p)<option value="{{ $p->id }}">{{ $p->name }}{{ $p->email ? ' ('.$p->email.')' : '' }}</option>@endforeach</select>
    <button>Verknüpfen</button></form>
  @endif
  <form method="post" action="{{ route('nutzer.funktionen', $n) }}">@csrf @method('PATCH')
   @foreach($funktionen as $f)
    <label class="row" style="border:0;padding:3px 0"><input type="checkbox" name="funktionen[]" value="{{ $f->value }}" @checked($n->darf($f))> <span>{{ $f->bezeichnung() }}</span></label>
   @endforeach
   <p><button class="primary">Funktionen speichern</button></p></form>
  <form method="post" action="{{ route('nutzer.rolle', $n) }}" class="row">@csrf
   <span class="dim">Rolle als Vorlage:</span>
   <select name="rolle" style="width:auto">@foreach(config('rollen') as $k => $r)<option value="{{ $k }}" title="{{ $r['kurz'] }}">{{ $r['name'] }}</option>@endforeach</select>
   <button>Funktionen übernehmen</button><span class="hint">Setzt die Haken wie bei dieser Rolle üblich. Danach einzeln änderbar.</span></form>
  <div class="row">
   <form method="post" action="{{ route('nutzer.aktiv', $n) }}">@csrf @method('PATCH')<button>{{ $n->aktiv ? 'Sperren' : 'Entsperren' }}</button></form>
   <form method="post" action="{{ route('nutzer.zuruecksetzen', $n) }}">@csrf<input type="hidden" name="was" value="passwort"><button>Neues Passwort</button></form>
   <form method="post" action="{{ route('nutzer.zuruecksetzen', $n) }}">@csrf<input type="hidden" name="was" value="zwei-faktor"><button>Zwei-Faktor zurücksetzen</button></form>
   <span class="hint">Zwei-Faktor: {{ $n->totp_bestaetigt_am ? 'eingerichtet' : 'noch nicht eingerichtet' }}</span></div>
 </details>
@endforeach
@endsection

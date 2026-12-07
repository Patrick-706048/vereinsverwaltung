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
@foreach($nutzer as $n)
 <div class="card"><header><h3>{{ $n->name }} <span class="dim">{{ $n->email }}</span></h3>
  <span class="pill {{ $n->aktiv ? 'ok' : 'bad' }}">{{ $n->aktiv ? 'aktiv' : 'gesperrt' }}</span></header>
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
 </div>
@endforeach
<form method="post" action="{{ route('nutzer.anlegen') }}" class="card">@csrf
 <h3>Neuer Nutzer</h3>
 <label class="f" for="nn">Name</label><input id="nn" name="name" type="text" required>
 <label class="f" for="ne">E-Mail</label><input id="ne" name="email" type="email" required>
 <p><button class="primary">Anlegen</button></p></form>
@endsection

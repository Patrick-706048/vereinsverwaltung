@extends('layouts.app')
@section('titel', 'Vorlage '.$reihe->name)
@section('inhalt')
<p class="hint"><a href="{{ route('projekte.index') }}">Projekte</a> › {{ $reihe->name }} › <b>Vorlage</b></p>
<h2>Vorlage: {{ $reihe->name }}</h2>
<x-hilfe k="vorlage" />
<p class="dim">Neue Projekte dieser Reihe erhalten eine Kopie. Spätere Änderungen der Vorlage ändern bestehende Projekte nicht.</p>
@foreach($reihe->vorlageBereiche as $b)
 <div class="card"><header><h3>{{ $b->name }}</h3>
   <details class="aendern"><summary>Bereich ändern</summary>
    <form method="post" action="{{ route('vorlage.bereich.aendern', $b) }}" class="row">@csrf @method('PUT')<input class="t" name="name" type="text" value="{{ $b->name }}" required><button>Speichern</button></form>
    <form method="post" action="{{ route('vorlage.bereich.loeschen', $b) }}" onsubmit="return confirm('Bereich samt seinen Aufgaben aus der Vorlage entfernen?')">@csrf @method('DELETE')<button>Bereich entfernen</button></form></details></header>
  @foreach($b->aufgaben as $a)
   <div class="row"><span class="t">{{ $a->titel }}</span>
   <span class="dim">{{ $a->tage_vor_termin === null ? 'ohne Fälligkeit' : abs($a->tage_vor_termin).' Tage '.($a->tage_vor_termin >= 0 ? 'vorher' : 'nachher') }}</span>
   <x-aufgabe-aendern :aufgabe="$a" :aendern="route('vorlage.aufgabe.aendern', $a)" :loeschen="route('vorlage.aufgabe.loeschen', $a)" /></div>
  @endforeach
  <form method="post" action="{{ route('vorlage.aufgabe', $b) }}" class="row">@csrf
   <input class="t" name="titel" type="text" placeholder="Neue Aufgabe" required>
   <input name="tage_vor_termin" type="number" placeholder="Tage vor dem Termin" style="width:170px;background:var(--bg);color:var(--text);border:1px solid var(--line);border-radius:8px;padding:9px">
   <button>Hinzufügen</button></form>
 </div>
@endforeach
<form method="post" action="{{ route('vorlage.bereich', $reihe) }}" class="card">@csrf
 <label class="f" for="bn">Neuer Verantwortungsbereich</label><div class="row" style="border:0"><input id="bn" name="name" type="text" required><button>Anlegen</button></div></form>
@foreach($errors->all() as $e)<div class="err">{{ $e }}</div>@endforeach
@endsection

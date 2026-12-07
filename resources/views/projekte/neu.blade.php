@extends('layouts.app')
@section('titel', 'Neues Projekt')
@section('inhalt')
<div style="max-width:480px"><h2>Neues Projekt</h2>
<x-hilfe k="projekt_neu" />
 <p class="dim">Bereiche und Aufgaben werden aus der Vorlage der Projektreihe kopiert.</p>
 <form method="post" action="{{ route('projekte.speichern') }}" class="card">@csrf
  <label class="f" for="reihe">Projektreihe</label>
  <select id="reihe" name="projektreihe_id" required>@foreach($reihen as $r)<option value="{{ $r->id }}">{{ $r->name }}</option>@endforeach</select>
  <label class="f" for="name">Name</label><input id="name" name="name" type="text" value="{{ old('name') }}" required>
  <label class="f" for="termin">Termin</label><input id="termin" name="termin" type="date" value="{{ old('termin') }}" required>
  @foreach($errors->all() as $e)<div class="err">{{ $e }}</div>@endforeach
  <p><button class="primary">Anlegen</button></p></form></div>
@endsection

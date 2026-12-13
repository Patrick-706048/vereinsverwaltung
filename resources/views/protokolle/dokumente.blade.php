@extends('layouts.app')
@section('titel', 'Dokumente')
@section('inhalt')
<h2>Dokumente</h2>
@include('protokolle._tabs')
<x-hilfe k="dokumente" />
<form method="get" class="row" style="border:0"><input class="t" name="q" type="text" value="{{ $suche }}" placeholder="Titel suchen"><button>Suchen</button></form>
@foreach($ordner as $o)
 <details class="card" @if($suche !== '' && $dokumente->has($o->id)) open @endif><summary>{{ $o->name }} <span class="dim">({{ $dokumente->get($o->id)?->count() ?? 0 }})</span></summary>
  @foreach($dokumente->get($o->id, []) as $p) @include('protokolle.eintrag') @endforeach
  @can('protokolle_verwalten')<details class="aendern"><summary>Ordner ändern</summary>
   <form method="post" action="{{ route('ordner.aendern', $o) }}" class="row">@csrf @method('PUT')<input class="t" name="name" type="text" value="{{ $o->name }}" required><button>Umbenennen</button></form>
   <form method="post" action="{{ route('ordner.loeschen', $o) }}" onsubmit="return confirm('Ordner entfernen? Die Dokumente bleiben erhalten.')">@csrf @method('DELETE')<button>Ordner entfernen</button></form></details>@endcan
 </details>
@endforeach
<div class="card"><h3>Ohne Ordner</h3>
 @forelse($dokumente->get(0, []) as $p) @include('protokolle.eintrag') @empty<p class="dim">Nichts.</p>@endforelse</div>
@can('protokolle_verwalten')
<x-fenster id="hochladen" titel="Dokument hochladen" knopf="Dokument hochladen" :primaer="true" :offen="$errors->any()" aufklapper="Dokument hochladen">
<form method="post" action="{{ route('protokolle.speichern') }}" enctype="multipart/form-data">@csrf<input type="hidden" name="art" value="sonstige">
 <label class="f" for="t">Titel</label><input id="t" name="titel" type="text" value="{{ old('titel') }}" required>
 <label class="f" for="o">Ordner</label><select id="o" name="ordner_id"><option value="">ohne Ordner</option>@foreach($ordner as $o)<option value="{{ $o->id }}" @selected((int) old('ordner_id') === $o->id)>{{ $o->name }}</option>@endforeach</select>
 <label class="f" for="d">Datum</label><input id="d" name="datum" type="date" value="{{ old('datum', now()->toDateString()) }}" required>
 <label class="f" for="f">Datei (PDF, DOCX, ODT, bis 15 MB)</label><input id="f" name="datei" type="file" accept=".pdf,.docx,.odt" required>
 @foreach($errors->all() as $e)<div class="err">{{ $e }}</div>@endforeach
 <p><button class="primary">Hochladen</button></p></form></x-fenster>
<form method="post" action="{{ route('ordner.anlegen') }}" class="row" style="border:0">@csrf<input class="t" name="name" type="text" placeholder="Neuer Ordner" required><button>Ordner anlegen</button></form>
@endcan
@endsection

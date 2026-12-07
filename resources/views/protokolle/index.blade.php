@extends('layouts.app')
@section('titel', 'Protokolle')
@section('inhalt')
<h2>Protokolle</h2>
<x-hilfe k="protokolle" />
<p class="dim">Nicht öffentlich. Sichtbar für alle mit Login.</p>
<p class="row" style="border:0"><a class="btn {{ $art === '' ? 'primary' : '' }}" href="{{ route('protokolle.index') }}">alle</a>
 @foreach(\App\Models\Protokoll::ARTEN as $k => $t)<a class="btn {{ $art === $k ? 'primary' : '' }}" href="{{ route('protokolle.index', ['art' => $k]) }}">{{ $t }}</a>@endforeach</p>
<div class="card">
 @forelse($protokolle as $p)
  <div class="row"><a class="t" href="{{ route('protokolle.datei', $p) }}">{{ $p->titel }}</a><span class="dim">{{ $p->datum->format('d.m.Y') }} · {{ \App\Models\Protokoll::ARTEN[$p->art] ?? $p->art }}</span>
   @can('protokolle_verwalten')<form method="post" action="{{ route('protokolle.loeschen', $p) }}" onsubmit="return confirm('Protokoll entfernen?')">@csrf @method('DELETE')<button title="Blendet das Protokoll aus der Liste aus. Die Datei bleibt zur Sicherheit im Archiv.">Aus Liste entfernen</button></form>@endcan</div>
 @empty<p class="dim">Keine Protokolle.</p>@endforelse
</div>
@can('protokolle_verwalten')
<form method="post" action="{{ route('protokolle.speichern') }}" enctype="multipart/form-data" class="card">@csrf<h3>Protokoll hochladen</h3>
 <label class="f" for="t">Titel</label><input id="t" name="titel" type="text" required>
 <label class="f" for="a">Art</label><select id="a" name="art">@foreach(\App\Models\Protokoll::ARTEN as $k => $t)<option value="{{ $k }}">{{ $t }}</option>@endforeach</select>
 <label class="f" for="d">Datum der Sitzung</label><input id="d" name="datum" type="date" required>
 <label class="f" for="f">Datei (PDF, DOCX, ODT, bis 15 MB)</label><input id="f" name="datei" type="file" accept=".pdf,.docx,.odt" required>
 @foreach($errors->all() as $e)<div class="err">{{ $e }}</div>@endforeach
 <p><button class="primary">Hochladen</button></p></form>
@endcan
@endsection

@extends('layouts.app')
@section('titel', 'Sitzungsprotokolle')
@section('inhalt')
<h2>Sitzungsprotokolle</h2>
@include('protokolle._tabs')
<x-hilfe k="protokolle" />
<p class="row" style="border:0"><a class="btn {{ $art === '' ? 'primary' : '' }}" href="{{ route('protokolle.index') }}">alle</a>
 @foreach(\App\Models\Protokoll::SITZUNGEN as $k)<a class="btn {{ $art === $k ? 'primary' : '' }}" href="{{ route('protokolle.index', ['art' => $k]) }}">{{ \App\Models\Protokoll::ARTEN[$k] }}</a>@endforeach</p>
<div class="card">
 @forelse($protokolle as $p) @include('protokolle.eintrag') @empty<p class="dim">Noch keine Protokolle.</p>@endforelse
</div>
@can('protokolle_verwalten')
<x-fenster id="hochladen" titel="Protokoll hochladen" knopf="Protokoll hochladen" :primaer="true" :offen="$errors->any()" aufklapper="Protokoll hochladen">
<form method="post" action="{{ route('protokolle.speichern') }}" enctype="multipart/form-data">@csrf
 <label class="f" for="t">Titel</label><input id="t" name="titel" type="text" value="{{ old('titel') }}" required>
 <label class="f" for="a">Art</label><select id="a" name="art">@foreach(\App\Models\Protokoll::SITZUNGEN as $k)<option value="{{ $k }}" @selected(old('art') === $k)>{{ \App\Models\Protokoll::ARTEN[$k] }}</option>@endforeach</select>
 <label class="f" for="d">Datum der Sitzung</label><input id="d" name="datum" type="date" value="{{ old('datum') }}" required>
 <label class="f" for="f">Datei (PDF, DOCX, ODT, bis 15 MB)</label><input id="f" name="datei" type="file" accept=".pdf,.docx,.odt" required>
 @foreach($errors->all() as $e)<div class="err">{{ $e }}</div>@endforeach
 <p><button class="primary">Hochladen</button></p></form></x-fenster>
@endcan
@endsection

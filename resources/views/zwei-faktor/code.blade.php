@extends('layouts.app')
@section('titel', 'Code eingeben')
@section('inhalt')
<div style="max-width:380px;margin:40px auto"><h2>Zweiter Schritt</h2>
<x-hilfe k="zwei_faktor_code" />
 <p class="dim">Gib den 6-stelligen Code aus deiner Authenticator-App ein, oder einen Wiederherstellungscode.</p>
 <form method="post" action="{{ route('zf.code') }}" class="card">@csrf
  <label class="f" for="code">Code</label><input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" autofocus required>
  @error('code')<div class="err">{{ $message }}</div>@enderror
  <p><button class="primary" style="width:100%">Bestätigen</button></p></form></div>
@endsection

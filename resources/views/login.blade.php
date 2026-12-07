@extends('layouts.app')
@section('titel', 'Anmelden')
@section('inhalt')
<div style="max-width:380px;margin:40px auto">
 <h2>Anmelden</h2>
 <form method="post" action="{{ url('/anmelden') }}" class="card">@csrf
  <label class="f" for="email">E-Mail</label><input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus>
  @error('email')<div class="err">{{ $message }}</div>@enderror
  <label class="f" for="password">Passwort</label><input id="password" name="password" type="password" required>
  <p><button class="primary" style="width:100%">Anmelden</button></p>
  <p class="hint">Du bleibst 7 Tage angemeldet, wenn du die Seite zwischendurch aufrufst.</p>
 </form>
</div>
@endsection

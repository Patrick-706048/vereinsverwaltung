@extends('layouts.app')
@section('titel', 'Passwort ändern')
@section('inhalt')
<div style="max-width:420px;margin:30px auto"><h2>Passwort ändern</h2>
 @if(auth()->user()->muss_passwort_aendern)<p class="warn">Bitte vergib jetzt ein eigenes Passwort.</p>@endif
 <form method="post" action="{{ route('passwort.aendern') }}" class="card">@csrf @method('PUT')
  <label class="f" for="a">Aktuelles Passwort</label><input id="a" name="aktuell" type="password" required>
  <label class="f" for="p">Neues Passwort (mindestens 12 Zeichen, Buchstaben und Ziffern)</label><input id="p" name="password" type="password" required>
  <label class="f" for="c">Wiederholen</label><input id="c" name="password_confirmation" type="password" required>
  @foreach($errors->all() as $e)<div class="err">{{ $e }}</div>@endforeach
  <p><button class="primary">Speichern</button></p></form>
<form method="post" action="{{ route('passwort.andere') }}" class="card">@csrf
  <h3>Angemeldet bleiben</h3>
  <p class="dim">Du bleibst auf diesem Gerät 7 Tage angemeldet, solange du die Seite zwischendurch aufrufst. Ist ein Gerät verloren gegangen, kannst du hier alle anderen Geräte abmelden.</p>
  <label class="f" for="a2">Aktuelles Passwort</label><input id="a2" name="aktuell" type="password" required>
  <p><button>Alle anderen Geräte abmelden</button></p></form>
</div>
@endsection

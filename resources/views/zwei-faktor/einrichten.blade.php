@extends('layouts.app')
@section('titel', 'Zwei-Faktor einrichten')
@section('inhalt')
<div style="max-width:460px;margin:30px auto"><h2>Zwei-Faktor einrichten</h2>
 <p class="dim">Pflicht für alle mit Login. Scanne den Code mit einer Authenticator-App (z. B. die Passwörter-App des iPhones) und gib danach den angezeigten 6-stelligen Code ein.</p>
 <div class="card" style="text-align:center"><div style="background:#fff;display:inline-block;padding:6px;border-radius:8px">{!! $qr !!}</div>
  <p class="hint">Falls das Scannen nicht geht, Schlüssel eintippen:<br><code>{{ $geheimnis }}</code></p></div>
 <form method="post" action="{{ route('zf.einrichten') }}" class="card">@csrf
  <label class="f" for="code">Code aus der App</label><input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" required>
  @error('code')<div class="err">{{ $message }}</div>@enderror
  <p><button class="primary" style="width:100%">Einrichtung abschließen</button></p></form></div>
@endsection

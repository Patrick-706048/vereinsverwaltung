@extends('layouts.app')
@section('titel', 'Kein Zugriff')
@section('inhalt')<div style="max-width:520px;margin:50px auto;text-align:center"><div class="card"><h2>Kein Zugriff</h2><p>Dafür hast du keine Berechtigung. Wenn du das brauchst, frag den Vorstand, ob dir die passende Funktion freigeschaltet werden kann.</p>@if(config('app.verein_kontakt'))<p class="hint">Kontakt: {{ config('app.verein_kontakt') }}</p>@endif<p><a class="btn" href="{{ url('/') }}">Zur Startseite</a></p></div></div>@endsection

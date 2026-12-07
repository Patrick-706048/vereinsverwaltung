@extends('layouts.app')
@section('titel', 'Zu viele Versuche')
@section('inhalt')<div style="max-width:520px;margin:50px auto;text-align:center"><div class="card"><h2>Zu viele Versuche</h2><p>Du hast in kurzer Zeit zu oft etwas abgeschickt. Bitte warte eine Minute und versuche es dann noch einmal.</p>@if(config('app.verein_kontakt'))<p class="hint">Kontakt: {{ config('app.verein_kontakt') }}</p>@endif<p><a class="btn" href="{{ url('/') }}">Zur Startseite</a></p></div></div>@endsection

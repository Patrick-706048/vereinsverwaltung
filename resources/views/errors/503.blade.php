@extends('layouts.app')
@section('titel', 'Gerade nicht erreichbar')
@section('inhalt')<div style="max-width:520px;margin:50px auto;text-align:center"><div class="card"><h2>Gerade nicht erreichbar</h2><p>Die Verwaltung wird gerade gewartet. Bitte versuche es in ein paar Minuten noch einmal.</p>@if(config('app.verein_kontakt'))<p class="hint">Kontakt: {{ config('app.verein_kontakt') }}</p>@endif<p><a class="btn" href="{{ url('/') }}">Zur Startseite</a></p></div></div>@endsection

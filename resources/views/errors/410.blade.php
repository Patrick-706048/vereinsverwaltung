@extends('layouts.app')
@section('titel', 'Nicht mehr gültig')
@section('inhalt')<div style="max-width:520px;margin:50px auto;text-align:center"><div class="card"><h2>Nicht mehr gültig</h2><p>Dieser Link oder diese Seite gilt nicht mehr.</p>@if(config('app.verein_kontakt'))<p class="hint">Kontakt: {{ config('app.verein_kontakt') }}</p>@endif<p><a class="btn" href="{{ url('/') }}">Zur Startseite</a></p></div></div>@endsection

@extends('layouts.app')
@section('titel', 'Seite nicht gefunden')
@section('inhalt')<div style="max-width:520px;margin:50px auto;text-align:center"><div class="card"><h2>Seite nicht gefunden</h2><p>Diese Seite gibt es nicht (mehr). Prüfe die Adresse oder geh zurück zur Startseite.</p>@if(config('app.verein_kontakt'))<p class="hint">Kontakt: {{ config('app.verein_kontakt') }}</p>@endif<p><a class="btn" href="{{ url('/') }}">Zur Startseite</a></p></div></div>@endsection

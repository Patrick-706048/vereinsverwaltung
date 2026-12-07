@extends('layouts.app')
@section('titel', 'Etwas ist schiefgegangen')
@section('inhalt')<div style="max-width:520px;margin:50px auto;text-align:center"><div class="card"><h2>Etwas ist schiefgegangen</h2><p>Das war nicht deine Schuld. Bitte versuche es gleich noch einmal. Hilft das nicht, melde es über „Rückmeldung“ oder beim Vorstand.</p>@if(config('app.verein_kontakt'))<p class="hint">Kontakt: {{ config('app.verein_kontakt') }}</p>@endif<p><a class="btn" href="{{ url('/') }}">Zur Startseite</a></p></div></div>@endsection

@extends('layouts.app')
@section('titel', 'Wiederherstellungscodes')
@section('inhalt')
<div style="max-width:460px;margin:30px auto"><h2>Wiederherstellungscodes</h2>
 <p class="warn">Diese Codes werden nur jetzt angezeigt. Jeder gilt einmal. Bewahre sie in deiner Passwörter-App auf, nicht in der Verwaltung.</p>
 <div class="card"><pre style="margin:0;font-size:16px">@foreach($codes as $c){{ $c }}
@endforeach</pre></div>
 <p><a class="btn primary" href="{{ route('projekte.index') }}">Weiter</a></p></div>
@endsection

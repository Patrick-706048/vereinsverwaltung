@extends('layouts.app')
@section('titel', $person->name)
@section('inhalt')
<p class="hint"><a href="{{ route('personen.index') }}">Personen</a> › <b>{{ $person->name }}</b></p>
<h2>{{ $person->name }} <span class="dim" style="font-size:14px">Person bearbeiten</span></h2>
<form method="post" action="{{ route('personen.aendern', $person) }}" class="card">@csrf @method('PUT')@include('personen.formular')<p><button class="primary">Speichern</button></p></form>
<p><a class="btn" href="{{ route('nachweise.person', $person) }}">Unterweisungen und Erlaubnisse</a> <a class="btn" href="{{ route('datenschutz.person', $person) }}">Datenschutz: Auskunft und Löschen</a></p>
<div class="card"><h3>Projekte</h3>@forelse($person->projekte as $pr)<div class="row"><a href="{{ route('projekte.show', $pr) }}">{{ $pr->name }}</a></div>@empty<p class="dim">Noch bei keinem Projekt beteiligt.</p>@endforelse</div>
@endsection

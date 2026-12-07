@extends('layouts.app')
@section('titel', 'Projekte')
@section('inhalt')
<h2>Projekte</h2>
<x-hilfe k="projekte" />
@can('projekte_verwalten')
<p><a class="btn primary" href="{{ route('projekte.neu') }}">Neues Projekt</a></p>
@endcan
@forelse($reihen as $reihe)
 <div class="card"><header><h3>{{ $reihe->name }}</h3>@can('projekte_verwalten')<a class="btn" href="{{ route('vorlage.show', $reihe) }}">Vorlage</a>@endcan</header>
  @foreach($reihe->projekte as $p)
   <div class="row"><a class="t" href="{{ route('projekte.show', $p) }}">{{ $p->name }}</a>
    <span class="dim">{{ $p->termin->translatedFormat('d.m.Y') }}</span>
    <span class="pill {{ $p->tageBisTermin() < 0 ? 'dim' : 'info' }}">{{ $p->tageBisTermin() < 0 ? 'vorbei' : 'noch '.$p->tageBisTermin().' Tage' }}</span></div>
  @endforeach
 </div>
@empty
 <p class="dim">Noch keine Projekte.</p>
@endforelse
@can('projekte_verwalten')
<form method="post" action="{{ route('reihen.anlegen') }}" class="card">@csrf
 <label class="f" for="rn">Neue Projektreihe (z. B. Theater, Sommerfest)</label>
 <div class="row" style="border:0"><input id="rn" name="name" type="text" required><button>Anlegen</button></div></form>
@endcan
@endsection

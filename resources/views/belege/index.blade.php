@extends('layouts.app')
@section('titel', 'Belege')
@section('inhalt')
<h2>Belege</h2>
<x-hilfe k="belege" />
<p class="row" style="border:0">
 @can('belege-neu')<a class="btn primary" href="{{ route('belege.neu') }}">Beleg hochladen</a>@endcan
 @can('belege_erstatten')
 @if($kompakt)
 <x-fenster id="export" titel="Export für die Steuerberatung" knopf="Export (CSV)"><form method="get" action="{{ route('belege.csv') }}" class="row" style="border:0"><span class="dim">Welches Jahr?</span>
 <select name="jahr" style="width:auto">@foreach([now()->year + 1, now()->year, now()->year - 1] as $j)<option value="{{ $j }}" @selected($j === now()->year)>{{ $j }}</option>@endforeach<option value="alle">alle Jahre</option></select><button>CSV laden</button></form></x-fenster>
 @endif
 @endcan
 @if($filter)<a class="btn" href="{{ route('belege.index') }}">Filter aufheben</a>@endif</p>
<div class="grid kacheln">
 @foreach(\App\Enums\BelegStatus::cases() as $s)
  <a class="card" href="{{ route('belege.index', ['status' => $s->value]) }}" style="color:inherit;text-decoration:none;{{ $filter === $s->value ? 'border-color:var(--blue)' : '' }}"><small class="dim">{{ strtoupper($s->bezeichnung()) }}</small><div class="big {{ $s->farbe() }}">{{ $zaehler[$s->value]->n ?? 0 }}</div>
   <span class="dim">{{ number_format(($zaehler[$s->value]->summe ?? 0) / 100, 2, ',', '.') }} €</span></a>
 @endforeach
</div>
@if($zuErstatten->isNotEmpty())
 <div class="card"><header><h3>Noch zu erstatten, nach Person</h3></header>
  @foreach($zuErstatten as $liste)
   <div class="row"><span class="t"><b>{{ $liste->first()->einreicher->name }}</b> · {{ $liste->count() }} Beleg(e)</span><b>{{ number_format($liste->sum('betrag_cent') / 100, 2, ',', '.') }} €</b></div>
  @endforeach</div>
@endif
<div class="card">
 @forelse($belege as $b)
  <div class="row"><a class="t" href="{{ route('belege.show', $b) }}">{{ $b->titel }}</a><span class="dim">{{ $b->rechnungsdatum->format('d.m.Y') }} · {{ $b->einreicher->name }}</span>
   <b>{{ $b->betrag() }}</b>
   @if($b->storniert_am)<span class="pill bad">storniert</span>@else<span class="pill {{ $b->statusEnum()->farbe() }}">{{ $b->statusEnum()->bezeichnung() }}</span>@endif</div>
 @empty<p class="dim">Keine Belege.</p>@endforelse
</div>
@can('belege_erstatten')
@unless($kompakt)
<form method="get" action="{{ route('belege.csv') }}" class="row" style="border:0"><span class="dim">Export für die Steuerberatung:</span>
 <select name="jahr" style="width:auto">@foreach([now()->year + 1, now()->year, now()->year - 1] as $j)<option value="{{ $j }}" @selected($j === now()->year)>{{ $j }}</option>@endforeach<option value="alle">alle Jahre</option></select><button>CSV laden</button></form>
@endunless
@endcan
@endsection

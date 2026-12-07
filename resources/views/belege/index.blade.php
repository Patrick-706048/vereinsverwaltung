@extends('layouts.app')
@section('titel', 'Belege')
@section('inhalt')
<h2>Belege</h2>
<x-hilfe k="belege" />
<p class="row" style="border:0">
 @can('belege_erfassen')<a class="btn primary" href="{{ route('belege.neu') }}">Beleg hochladen</a>@endcan
 @can('belege_erstatten')<a class="btn" href="{{ route('belege.csv', ['jahr' => now()->year]) }}">Export {{ now()->year }} (CSV)</a><a class="btn" href="{{ route('belege.csv', ['jahr' => now()->year + 1]) }}">Export {{ now()->year + 1 }}</a><a class="btn" href="{{ route('belege.csv', ['jahr' => 'alle']) }}" title="Alle Jahre, einschließlich stornierter Belege">Export alle Jahre</a>@endcan
 <a class="btn" href="{{ route('belege.index') }}">alle</a>
 @foreach(\App\Enums\BelegStatus::cases() as $s)<a class="btn {{ $filter === $s->value ? 'primary' : '' }}" href="{{ route('belege.index', ['status' => $s->value]) }}">{{ $s->bezeichnung() }}</a>@endforeach</p>
<div class="grid">
 @foreach(\App\Enums\BelegStatus::cases() as $s)
  <div class="card"><small class="dim">{{ strtoupper($s->bezeichnung()) }}</small><div class="big {{ $s->farbe() }}">{{ $zaehler[$s->value]->n ?? 0 }}</div>
   <span class="dim">{{ number_format(($zaehler[$s->value]->summe ?? 0) / 100, 2, ',', '.') }} €</span></div>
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
@endsection

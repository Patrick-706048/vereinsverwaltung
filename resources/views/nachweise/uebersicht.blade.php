@extends('layouts.app')
@section('titel', 'Nachweise')
@section('inhalt')
<h2>Nachweise {{ $jahr }}</h2>
<x-hilfe k="nachweise" />
<p><a class="btn" href="?jahr={{ $jahr - 1 }}{{ $alle ? '&alle=1' : '' }}">← {{ $jahr - 1 }}</a> <a class="btn" href="?jahr={{ $jahr + 1 }}{{ $alle ? '&alle=1' : '' }}">{{ $jahr + 1 }} →</a> @can('nachweise_senden')<a class="btn" href="{{ route('nachweise.texte') }}">Texte bearbeiten</a>@endcan</p>
<p><a class="btn {{ $alle ? '' : 'primary' }}" href="?jahr={{ $jahr }}">Beteiligte {{ $jahr }}</a> <a class="btn {{ $alle ? 'primary' : '' }}" href="?jahr={{ $jahr }}&alle=1">alle Personen</a></p>
<div class="card">
 @if($personen->isEmpty())<p class="dim">Für {{ $jahr }} ist noch niemand an einem Projekt beteiligt.</p>@endif
 @foreach($personen as $p)
  @php($mine = $nachweise->get($p->id, collect()))
  <div class="row"><span class="t"><a href="{{ route('nachweise.person', $p) }}"><b>{{ $p->name }}</b></a> <span class="dim">{{ $p->ist_mitglied ? 'Mitglied' : 'Gast' }}</span></span>
   @foreach(['sicherheit' => 'Sicherheit', 'hygiene' => 'Hygiene'] as $art => $titel)
    @php($n = $mine->where('art', $art)->sortByDesc('id')->first())
    @php($noetig = $p->braucht(\App\Enums\NachweisArt::from($art)))
    @php($s = $n?->status() ?? ($noetig ? 'fehlt' : 'nicht nötig'))
    <span class="nowrap">@if($n?->unterzeichnet_am && auth()->user()->can('nachweise_senden'))<a class="pill {{ ['unterschrieben'=>'ok','widerrufen'=>'bad','nicht erteilt'=>'info','offen'=>'warn','abgelaufen'=>'bad','fehlt'=>'dim','nicht nötig'=>'dim'][$s] }}" href="{{ route('nachweise.show', $n) }}" title="Unterschrift ansehen">{{ $titel }}: {{ $s }} ›</a>
    @else <span class="pill {{ ['unterschrieben'=>'ok','widerrufen'=>'bad','nicht erteilt'=>'info','offen'=>'warn','abgelaufen'=>'bad','fehlt'=>'dim','nicht nötig'=>'dim'][$s] }}">{{ $titel }}: {{ $s }}</span> @endif
    @can('vor_ort_unterschreiben') @if($s !== 'unterschrieben' && $noetig && in_array($jahr, [now()->year, now()->year + 1]))<form method="post" action="{{ route('vorort.anlegen') }}">@csrf<input type="hidden" name="person_id" value="{{ $p->id }}"><input type="hidden" name="art" value="{{ $art }}"><input type="hidden" name="jahr" value="{{ $jahr }}"><button title="Vor Ort unterschreiben lassen" style="padding:4px 10px">Vor Ort</button></form>@endif @endcan</span>
   @endforeach</div>
 @endforeach
</div>
@foreach($errors->all() as $e)<div class="err">{{ $e }}</div>@endforeach
@endsection

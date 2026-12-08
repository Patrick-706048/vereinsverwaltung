@extends('layouts.app')
@section('titel', 'Nachweise')
@section('inhalt')
<h2>Nachweise {{ $jahr }}</h2>
<x-hilfe k="nachweise" />
<p><a class="btn" href="?jahr={{ $jahr - 1 }}">← {{ $jahr - 1 }}</a> <a class="btn" href="?jahr={{ $jahr + 1 }}">{{ $jahr + 1 }} →</a> @can('nachweise_senden')<a class="btn" href="{{ route('nachweise.texte') }}">Texte bearbeiten</a>@endcan</p>
<div class="card">
 @foreach($personen as $p)
  @php($mine = $nachweise->get($p->id, collect()))
  <div class="row"><span class="t"><b>{{ $p->name }}</b> <span class="dim">{{ $p->ist_mitglied ? 'Mitglied' : 'Gast' }}</span></span>
   @foreach(['sicherheit' => 'Sicherheit', 'hygiene' => 'Hygiene'] as $art => $titel)
    @php($n = $mine->where('art', $art)->sortByDesc('id')->first())
    @php($noetig = $p->braucht(\App\Enums\NachweisArt::from($art)))
    @php($s = $n?->status() ?? ($noetig ? 'fehlt' : 'nicht nötig'))
    <span class="nowrap">@if($n?->unterzeichnet_am && auth()->user()->can('nachweise_senden'))<a class="pill {{ ['unterschrieben'=>'ok','widerrufen'=>'bad','offen'=>'warn','abgelaufen'=>'bad','fehlt'=>'dim','nicht nötig'=>'dim'][$s] }}" href="{{ route('nachweise.show', $n) }}" title="Unterschrift ansehen">{{ $titel }}: {{ $s }} ›</a>
    @else <span class="pill {{ ['unterschrieben'=>'ok','widerrufen'=>'bad','offen'=>'warn','abgelaufen'=>'bad','fehlt'=>'dim','nicht nötig'=>'dim'][$s] }}">{{ $titel }}: {{ $s }}</span> @endif
    @can('vor_ort_unterschreiben') @if($s !== 'unterschrieben' && $noetig)<form method="post" action="{{ route('vorort.anlegen') }}">@csrf<input type="hidden" name="person_id" value="{{ $p->id }}"><input type="hidden" name="art" value="{{ $art }}"><button title="Vor Ort unterschreiben lassen" style="padding:4px 10px">Vor Ort</button></form>@endif @endcan</span>
   @endforeach</div>
 @endforeach
</div>
@foreach($errors->all() as $e)<div class="err">{{ $e }}</div>@endforeach
@endsection

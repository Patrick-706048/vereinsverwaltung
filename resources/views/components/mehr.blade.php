@props(['titel', 'offen' => false, 'karte' => false])
{{-- Aufgeräumt: einklappbar. Erweitert: direkt sichtbar, wie bisher. --}}
@if($kompakt ?? false)
<details class="{{ $karte ? 'card ' : '' }}mehr" @if($offen) open @endif><summary>{{ $titel }}</summary>{{ $slot }}</details>
@elseif($karte)
<div class="card"><header><h3>{{ $titel }}</h3></header>{{ $slot }}</div>
@else
{{ $slot }}
@endif

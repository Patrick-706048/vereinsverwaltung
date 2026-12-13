@props(['id', 'titel', 'knopf', 'offen' => false, 'primaer' => false])
{{-- Aufgeräumt: Knopf öffnet ein Fenster. Erweitert: der Inhalt steht direkt auf der Seite. --}}
@if($kompakt ?? false)
<button type="button" class="btn {{ $primaer ? 'primary' : '' }}" data-fenster="{{ $id }}">{{ $knopf }}</button>
<dialog id="{{ $id }}" class="fenster" @if($offen) data-offen @endif>
 <form method="dialog" class="fenster-kopf"><h3>{{ $titel }}</h3><button aria-label="Schließen">✕</button></form>
 {{ $slot }}
</dialog>
@else
{{ $slot }}
@endif

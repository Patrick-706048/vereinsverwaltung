@if($nachweis->person->minderjaehrig())<p>Guten Tag{{ $nachweis->person->sorgeberechtigte_name ? ' '.$nachweis->person->sorgeberechtigte_name : '' }},</p>@else<p>Hallo {{ $nachweis->person->name }},</p>@endif
<p>danke für die Unterschrift{{ $nachweis->person->minderjaehrig() ? ' für '.$nachweis->person->name : '' }}. Im Anhang findest du die Kopie: <b>{{ $nachweis->artEnum()->bezeichnung() }}</b>, unterschrieben am {{ $nachweis->unterzeichnet_am->lokal()->format('d.m.Y H:i') }}.</p>
<p>{{ $verein }}</p>
@include('mail.fuss')

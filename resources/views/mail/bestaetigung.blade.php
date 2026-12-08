@if($nachweis->person->minderjaehrig())<p>Guten Tag{{ $nachweis->person->sorgeberechtigte_name ? ' '.$nachweis->person->sorgeberechtigte_name : '' }},</p>@else<p>Hallo {{ $nachweis->person->name }},</p>@endif
<p>wir bestätigen den Eingang der Unterschrift{{ $nachweis->person->minderjaehrig() ? ' für '.$nachweis->person->name : '' }}: <b>{{ $nachweis->artEnum()->bezeichnung() }}</b>, am {{ $nachweis->unterzeichnet_am->lokal()->format('d.m.Y H:i') }}.</p>
<p>{{ $verein }}</p>
@include('mail.fuss')

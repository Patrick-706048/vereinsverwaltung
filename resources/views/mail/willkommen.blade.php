<p>Hallo {{ $person->name }},</p>
<div style="white-space:pre-wrap">{{ $text->text }}</div>
<hr>
<p><b>Gespeicherte Angaben zu dir</b> (Mitgliederverwaltung von {{ $verein }}):<br>
Name: {{ $person->name }}<br>
E-Mail: {{ $person->email ?: '–' }}<br>
Geburtsdatum: {{ $person->geburtsdatum ? $person->geburtsdatum->format('d.m.Y') : '–' }}</p>
@if($datenschutz)<p>Datenschutzhinweise: <a href="{{ $datenschutz }}">{{ $datenschutz }}</a></p>@endif
@if($satzung)<p>Satzung: <a href="{{ $satzung }}">{{ $satzung }}</a></p>@endif
<p>{{ $verein }}</p>
@include('mail.fuss')

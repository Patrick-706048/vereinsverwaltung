@if($nachweis->person->minderjaehrig())
<p>{{ $nachweis->person->sorgeberechtigte_name ? 'Guten Tag '.$nachweis->person->sorgeberechtigte_name : 'Guten Tag' }},</p>
<p>{{ $nachweis->person->name }} wirkt {{ $nachweis->projekt ? 'im Projekt „'.$nachweis->projekt->name.'“' : 'bei Veranstaltungen' }} von {{ config('app.verein_name') }} mit. Dafür brauchen wir von Ihnen als sorgeberechtigter Person eine Unterschrift: <b>{{ $nachweis->artEnum()->bezeichnung() }}</b>.</p>
@else
<p>Hallo {{ $nachweis->person->name }},</p>
<p>für {{ $nachweis->projekt ? 'das Projekt „'.$nachweis->projekt->name.'“' : 'das Jahr '.$nachweis->jahr }} brauchen wir von dir eine Unterschrift: <b>{{ $nachweis->artEnum()->bezeichnung() }}</b>.</p>
@endif
@if($nachweis->text->anhang_pfad)<p>Das Dokument zur Unterweisung ist dieser Mail angehängt. Bitte lies es vor dem Unterschreiben.</p>@endif
<p><a href="{{ $link }}">Jetzt lesen und unterschreiben</a></p>
<p>Der Link gilt nur für dich, funktioniert einmal und läuft am {{ $nachweis->gueltig_bis->format('d.m.Y') }} ab. Bitte nicht weiterleiten.</p>
<p>{{ $verein }}</p>
@include('mail.fuss')

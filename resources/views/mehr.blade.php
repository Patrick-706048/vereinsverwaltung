@extends('layouts.app')
@section('titel', 'Mehr')
@section('inhalt')
<h2>Mehr</h2>
<p class="dim">Selteneres und Einstellungen.</p>
<div class="grid">
 @if(auth()->user()->can('nachweise_senden') || auth()->user()->can('vor_ort_unterschreiben'))<a class="card" href="{{ route('nachweise.uebersicht') }}" style="color:inherit;text-decoration:none"><h3>Nachweise</h3><span class="dim">Sicherheit und Hygiene je Jahr, alle Personen</span></a>@endif
 @can('mitglieder_verwalten')<a class="card" href="{{ route('beitritte.index') }}" style="color:inherit;text-decoration:none"><h3>Beitritte {!! $offeneBeitritte ? '<span class="pill warn">'.$offeneBeitritte.'</span>' : '' !!}</h3><span class="dim">Anträge zur Mitgliedschaft</span></a>
 <a class="card" href="{{ route('kuendigungen.index') }}" style="color:inherit;text-decoration:none"><h3>Kündigungen {!! $offeneKuendigungen ? '<span class="pill warn">'.$offeneKuendigungen.'</span>' : '' !!}</h3><span class="dim">Austritte bearbeiten</span></a>
 <a class="card" href="{{ route('datenschutz.uebersicht') }}" style="color:inherit;text-decoration:none"><h3>Löschkonzept und Fristen</h3><span class="dim">Datenschutz, Auskunft, Löschen</span></a>@endcan
 @can('feedback_verwalten')<a class="card" href="{{ route('feedback.alle') }}" style="color:inherit;text-decoration:none"><h3>Rückmeldungen</h3><span class="dim">Vorschläge und Fehlermeldungen</span></a>@endcan
 @can('rechte_verwalten')<a class="card" href="{{ route('nutzer.index') }}" style="color:inherit;text-decoration:none"><h3>Nutzer und Rechte</h3><span class="dim">Zugänge, Funktionen, Sperren</span></a>@endcan
 <a class="card" href="{{ route('feedback.formular', ['seite' => '/mehr']) }}" style="color:inherit;text-decoration:none"><h3>Rückmeldung geben</h3><span class="dim">Fehler melden oder etwas vorschlagen</span></a>
 <a class="card" href="{{ route('hilfe') }}" style="color:inherit;text-decoration:none"><h3>Hilfe</h3><span class="dim">Kurze Erklärungen zu jeder Seite</span></a>
 <a class="card" href="{{ route('passwort.aendern') }}" style="color:inherit;text-decoration:none"><h3>Mein Konto</h3><span class="dim">Passwort, Zwei-Faktor, andere Geräte abmelden</span></a>
</div>
<div class="card"><h3>Ansicht</h3>
 <p class="dim" style="margin:4px 0 8px">Aufgeräumt zeigt das Wichtige und versteckt Selteneres hinter Aufklappern und Fenstern. Erweitert zeigt alles direkt.</p>
 <form method="post" action="{{ route('ansicht') }}" class="btn-gruppe">@csrf
  <button name="ansicht" value="aufgeraeumt" class="{{ $kompakt ? 'primary' : '' }}">Aufgeräumt</button>
  <button name="ansicht" value="erweitert" class="{{ $kompakt ? '' : 'primary' }}">Erweitert</button></form></div>
@endsection

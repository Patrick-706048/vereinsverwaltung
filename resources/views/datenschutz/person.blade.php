@extends('layouts.app')
@section('titel', 'Datenschutz: '.$person->name)
@section('inhalt')
<p class="hint"><a href="{{ route('personen.bearbeiten', $person) }}">{{ $person->name }}</a> › <b>Datenschutz</b></p>
<h2>Datenschutz: {{ $person->name }}</h2>
<x-hilfe k="datenschutz_person" />
<div class="card"><h3>Auskunft</h3><p class="dim">Alle gespeicherten Angaben zu dieser Person als Datei (Auskunftsrecht). Der Abruf wird protokolliert.</p>
 <a class="btn primary" href="{{ route('datenschutz.export', $person) }}">Auskunft herunterladen (JSON)</a></div>
<div class="card"><h3>Löschen auf Antrag (Art. 17 DSGVO)</h3>
 <p class="dim">Entfernt Name, E-Mail, Geburtsdatum, Unterschriften, Nachweis-Dokumente und zugehörige Anträge unwiderruflich. Muss etwas noch aufbewahrt werden (Aufbewahrungsfristen der Nachweise), wird die Person stattdessen <b>gesperrt</b> (keine Mails, keine neuen Nachweise) und nach Fristende automatisch gelöscht. Die Person erhält eine Bestätigung per Mail.</p>
 @if($person->gesperrt_am)<div class="warn">Gesperrt seit {{ $person->gesperrt_am->format('d.m.Y') }}, Löschung beantragt am {{ $person->loeschantrag_am?->format('d.m.Y') }}. Wird automatisch gelöscht, sobald nichts mehr aufbewahrt werden muss.</div>@endif
 @if($hindernisse)<div class="warn">@foreach($hindernisse as $h)<div>{{ $h }}</div>@endforeach</div>@endif
 @foreach($errors->all() as $e)<div class="err">{{ $e }}</div>@endforeach
 <form method="post" action="{{ route('datenschutz.anonymisieren', $person) }}" onsubmit="return confirm('Wirklich löschen beziehungsweise sperren? Das ist nicht rückgängig zu machen.')">@csrf
  <label class="row" style="border:0"><input type="checkbox" name="identitaet" value="1"> <span>Die Identität der anfragenden Person ist geprüft.</span></label>
  <label class="row" style="border:0"><input type="checkbox" name="bestaetigung" value="1"> <span>Ich habe geprüft, dass keine andere Pflicht entgegensteht.</span></label>
  <button>Löschung durchführen</button></form>
 <h3 style="margin-top:14px">Außerdem prüfen (nicht automatisch)</h3>
 <ul class="dim"><li>Fotos und Videos der Person auf der Website und in Veröffentlichungen entfernen</li><li>Newsletter-Anmeldung (MailPoet) löschen</li><li>Erwähnungen in Protokollen: Vorstand entscheidet</li><li>Belege, die die Person eingereicht hat: gesetzliche Fristen, nicht löschbar</li></ul></div>
@endsection

@extends('layouts.app')
@section('titel', 'Willkommensmail')
@section('inhalt')
<h2>Willkommensmail für neue Mitglieder</h2>
<x-hilfe k="willkommen" />
<p class="dim">Geht automatisch an Personen, die der Vorstand aus einem Beitrittsantrag aufnimmt. Unter deinem Text stehen automatisch die gespeicherten Angaben sowie die Links zu Datenschutzhinweisen und Satzung (aus den Einstellungen). Den Wortlaut legt der Vorstand fest, die Informationspflichten sind vorab zu prüfen.</p>
<form method="post" action="{{ route('willkommen.speichern') }}" class="card">@csrf
 <span class="pill {{ $t ? 'ok' : 'warn' }}">{{ $t ? 'Fassung '.$t->version : 'noch kein Text, es geht keine Willkommensmail raus' }}</span>
 <label class="f" for="t">Betreff</label><input id="t" name="titel" type="text" value="{{ $t->titel ?? 'Willkommen im Verein' }}" required>
 <label class="f" for="x">Text</label><textarea id="x" name="text" rows="12" required style="width:100%;background:var(--bg);color:var(--text);border:1px solid var(--line);border-radius:8px;padding:9px;font:inherit">{{ $t->text ?? '' }}</textarea>
 @foreach($errors->all() as $e)<div class="err">{{ $e }}</div>@endforeach
 <p><button class="primary">Neue Fassung speichern</button></p></form>
@endsection

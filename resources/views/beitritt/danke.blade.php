@extends('layouts.app')
@section('titel', 'Danke')
@section('inhalt')<div style="max-width:520px;margin:50px auto"><div class="card"><h2>Fast geschafft</h2>
 <p>Wir haben dir eine E-Mail an <b>{{ $adresse ?? 'die angegebene Adresse' }}</b> geschickt. Öffne sie und tippe auf den Link „Antrag bestätigen“. Erst dann liegt dein Antrag dem Vorstand vor.</p>
 <p class="hint">Nichts angekommen? Schau im Spam-Ordner nach. Wenn nach ein paar Minuten nichts da ist, schick den Antrag einfach noch einmal ab, du bekommst dann eine neue E-Mail.</p></div></div>@endsection

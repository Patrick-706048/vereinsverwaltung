@extends('layouts.app')
@section('titel', 'Danke')
@section('inhalt')<div style="max-width:520px;margin:50px auto"><div class="card"><h2>Fast geschafft</h2>
 <p>Wir haben dir eine E-Mail an <b>{{ $adresse ?? 'die angegebene Adresse' }}</b> geschickt. Tippe darin auf „Kündigung bestätigen“. Erst dann gilt die Kündigung als eingegangen.</p>
 <p class="hint">Nichts angekommen? Schau im Spam-Ordner nach oder schick das Formular einfach noch einmal ab.</p></div></div>@endsection

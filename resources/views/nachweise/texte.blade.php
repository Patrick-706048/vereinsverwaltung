@extends('layouts.app')
@section('titel', 'Texte der Nachweise')
@section('inhalt')
<h2>Texte der Nachweise</h2>
<x-hilfe k="nachweise_texte" />
<p class="dim">Jede Änderung erzeugt eine neue Fassung. Schon unterschriebene Nachweise behalten die Fassung, die der Person gezeigt wurde. Es gibt keine vorgegebenen Texte: der Vorstand legt den Wortlaut fest, am besten nach rechtlicher Prüfung.</p>
@foreach($arten as $a)
 @php($t = $aktuell[$a->value])
 <form method="post" action="{{ route('nachweise.texte.speichern', $a->value) }}" enctype="multipart/form-data" class="card">@csrf
  <header><h3>{{ $a->bezeichnung() }}</h3><span class="pill {{ $t ? 'ok' : 'warn' }}">{{ $t ? 'Fassung '.$t->version : 'noch kein Text' }}</span></header>
  <label class="f" for="t{{ $a->value }}">Überschrift</label><input id="t{{ $a->value }}" name="titel" type="text" value="{{ $t->titel ?? '' }}" required>
  <label class="f" for="x{{ $a->value }}">Text (Platzhalter: &#123;projekt_name&#125;, &#123;projekt_termin&#125;, &#123;projekt_details&#125;, &#123;person_name&#125;, &#123;verein&#125;, &#123;jahr&#125;)</label><textarea id="x{{ $a->value }}" name="text" rows="8" required style="width:100%;background:var(--bg);color:var(--text);border:1px solid var(--line);border-radius:8px;padding:9px;font:inherit">{{ $t->text ?? '' }}</textarea>
  <label class="f" for="h{{ $a->value }}">Hinweise zum Datenschutz nach Art. 13 (optional, werden mit angezeigt und ins Dokument übernommen)</label><textarea id="h{{ $a->value }}" name="hinweise" rows="8" style="width:100%;background:var(--bg);color:var(--text);border:1px solid var(--line);border-radius:8px;padding:9px;font:inherit">{{ $t->hinweise ?? '' }}</textarea>
  <label class="f" for="z{{ $a->value }}">Zusätzliche freiwillige Frage als Kästchen (optional, z. B. Zustimmung zu sozialen Medien)</label><input id="z{{ $a->value }}" name="zusatzfrage" type="text" value="{{ $t->zusatzfrage ?? '' }}">
  @if($a->mitAnhang())<label class="f" for="a{{ $a->value }}">Gefährdungsbeurteilung als PDF (wird der Mail beigelegt){{ $t && $t->anhang_name ? ', aktuell: '.$t->anhang_name : '' }}</label><input id="a{{ $a->value }}" name="anhang" type="file" accept="application/pdf">@endif
  <p><button class="primary">Neue Fassung speichern</button></p></form>
@endforeach
@foreach($errors->all() as $e)<div class="err">{{ $e }}</div>@endforeach
@endsection

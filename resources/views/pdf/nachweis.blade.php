<!doctype html><html lang="de"><head><meta charset="utf-8"><style>
body{font-family:DejaVu Sans,sans-serif;font-size:11pt;color:#111}h1{font-size:16pt}.k{color:#555;font-size:9pt}.t{white-space:pre-wrap;margin:14px 0}
.u{border-top:1px solid #999;margin-top:30px;padding-top:6px}</style></head><body>
<div class="k">{{ $verein }}</div>
<h1>{{ $n->artEnum()->bezeichnung() }}</h1>
<div class="k">{{ $n->projekt ? 'Projekt: '.$n->projekt->name : 'Jahr: '.$n->jahr }} · Fassung {{ $n->text->version }} · {{ $n->text->titel }}</div>
<p>Person: <b>{{ $n->person->name }}</b></p>
<div class="t">{{ $n->text_gerendert ?? $n->text->text }}</div>
@if($n->zusatzfrage_gerendert)<p>{{ $n->zusatzfrage_gerendert }}: <b>{{ $n->zustimmung_oeffentlich ? 'ja' : 'nein' }}</b></p>@endif
<div class="u"><img src="{{ $unterschrift }}" style="max-width:320px;max-height:110px"><br>
{{ $n->unterzeichner_name }}{{ $n->sorgeberechtigt ? ' (sorgeberechtigte Person)' : '' }}<br>
<span class="k">unterschrieben am {{ $n->unterzeichnet_am->lokal()->format('d.m.Y H:i') }} · {{ $n->weg === 'vor_ort' ? 'vor Ort erfasst' : 'über persönlichen Link' }}</span></div>
@if($n->hinweise_gerendert)<div style="page-break-before:always"><h1>Hinweise zum Datenschutz</h1><div class="t">{{ $n->hinweise_gerendert }}</div></div>@endif
</body></html>

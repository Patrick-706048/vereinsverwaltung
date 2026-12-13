<!doctype html>
<html lang="de"><head><meta charset="utf-8"><style>
body{font:11px DejaVu Sans,sans-serif;color:#111} h1{font-size:18px;margin:0 0 4px} h2{font-size:13px;margin:16px 0 4px}
table{width:100%;border-collapse:collapse} th,td{border-bottom:1px solid #ccc;padding:3px 4px;text-align:left;vertical-align:top}
</style></head><body>
<h1>Abschlussbericht: {{ $projekt->name }}</h1>
<div>{{ $verein }} · Termin {{ $projekt->termin->format('d.m.Y') }} · Projektleitung: {{ $projekt->leitung?->name ?? 'niemand' }}</div>
<div>Abgeschlossen am {{ now()->lokal()->format('d.m.Y H:i') }} von {{ $von }}</div>
<h2>Prüfung</h2>
<table><tr><th>Punkt</th><th>Ergebnis</th><th>Begründung</th></tr>
@foreach($punkte as $p)<tr><td>{{ $p['titel'] }}</td><td>{{ $p['offen'] ? 'offen: '.implode(', ', $p['offen']) : 'in Ordnung' }}</td><td>{{ $p['offen'] ? ($gruende[$p['key']] ?? '') : '' }}</td></tr>@endforeach
</table>
<h2>Beteiligte und Nachweise</h2>
<table><tr><th>Name</th>@foreach(\App\Enums\NachweisArt::cases() as $a)<th>{{ $a->bezeichnung() }}</th>@endforeach</tr>
@foreach($matrix as $z)<tr><td>{{ $z['person']->name }}</td>@foreach(\App\Enums\NachweisArt::cases() as $a)@php($n = $z['stand'][$a->value])<td>{{ $n?->status() ?? ($z['person']->braucht($a) ? 'fehlt' : 'nicht nötig') }}{{ $n?->unterzeichnet_am ? ' ('.$n->unterzeichnet_am->format('d.m.Y').')' : '' }}</td>@endforeach</tr>@endforeach
</table>
<h2>Fotos, Videos und Anhänge</h2>
@if($anhaenge->isEmpty())<div>Nichts hinterlegt.</div>@else
<table><tr><th>Titel</th><th>Link oder Datei</th></tr>
@foreach($anhaenge as $a)<tr><td>{{ $a->titel }}</td><td>{{ $a->art === 'link' ? $a->url : $a->datei_name.' (SHA-256 '.substr((string) $a->datei_sha256, 0, 16).'…)' }}</td></tr>@endforeach</table>@endif
<h2>Belege</h2>
<table><tr><th>Datum</th><th>Zweck</th><th>Status</th><th>Betrag</th></tr>
@foreach($belege as $b)<tr><td>{{ $b->rechnungsdatum->format('d.m.Y') }}</td><td>{{ $b->titel }}</td><td>{{ $b->statusEnum()->bezeichnung() }}</td><td>{{ $b->betrag() }}</td></tr>@endforeach
<tr><th colspan="3">Summe</th><th>{{ number_format($belege->sum('betrag_cent') / 100, 2, ',', '.') }} €</th></tr></table>
</body></html>

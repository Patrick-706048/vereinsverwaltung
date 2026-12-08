@extends('layouts.app')
@section('titel', 'Löschkonzept')
@section('inhalt')
<h2>Löschkonzept und Fristen</h2>
<x-hilfe k="datenschutz" />
<p class="dim">Diese Fristen setzt die Verwaltung täglich automatisch um. Die Werte sind übliche Richtwerte. Der Vorstand bestätigt sie, bei den steuerlichen Fristen zusammen mit der Steuerberatung. Geändert werden sie in der Konfiguration der Anwendung.</p>
<div class="card"><table style="width:100%;border-collapse:collapse">
 @foreach([
  ['Sicherheitsunterweisung (Nachweis, Unterschrift, Dokument)', $f['nachweise_fristen']['sicherheit'].' Jahre nach Unterschrift', 'wird automatisch gelöscht'],
  ['Hygienebelehrung', $f['nachweise_fristen']['hygiene'].' Jahre nach Unterschrift', 'wird automatisch gelöscht'],
  ['Foto- und Videoerlaubnis', $f['nachweise_fristen']['foto'].' Jahre nach Unterschrift', 'wird automatisch gelöscht, bei Widerruf nach '.$f['widerrufene_nachweise_jahre'].' Jahren'],
  ['Personen ohne Mitgliedschaft und ohne Aktivität', $f['person_inaktiv_jahre'].' Jahre seit letzter Aktivität', 'werden anonymisiert, wenn nichts mehr aufbewahrt werden muss'],
  ['Unbestätigte Beitrittsanträge (E-Mail nicht bestätigt)', $f['unbestaetigte_beitritte_tage'].' Tage (6 Wochen)', 'werden gelöscht'],
  ['Kündigungsanträge', 'nie automatisch', 'müssen immer vom Vorstand bearbeitet werden, auch unbestätigte'],
  ['Abgelehnte Beitrittsanträge', $f['abgelehnte_antraege_monate'].' Monate nach Entscheidung', 'werden gelöscht'],
  ['Abgelaufene, nie unterschriebene Einmal-Links', $f['offene_nachweise_nach_ablauf_tage'].' Tage nach Ablauf', 'werden gelöscht'],
  ['Belege (Buchungsbelege)', $f['belege_aufbewahrung_jahre'].' Jahre ab Jahresende', $f['belege_automatisch_loeschen'] ? 'werden automatisch gelöscht' : 'werden nur gemeldet, Löschen von Hand nach Rücksprache mit der Steuerberatung'],
  ['Datenschutzprotokoll (Auskunft, Löschung)', $f['datenschutzprotokoll_jahre'].' Jahre', 'wird automatisch gelöscht'],
  ['Protokolle der Sitzungen', 'keine automatische Frist', 'bleiben, Vorstand entscheidet'],
 ] as [$was, $frist, $dann])
  <tr><td style="padding:7px;border-top:1px solid var(--line)">{{ $was }}</td><td style="padding:7px;border-top:1px solid var(--line)"><b>{{ $frist }}</b></td><td style="padding:7px;border-top:1px solid var(--line)" class="dim">{{ $dann }}</td></tr>
 @endforeach</table></div>
<div class="card"><h3>Heute fällig zur Anonymisierung</h3>
 @forelse($faellig as $p)<div class="row"><span class="t">{{ $p->name }}</span><span class="dim">letzte Aktivität {{ $p->letzteAktivitaet()->format('d.m.Y') }}</span></div>@empty<p class="dim">Niemand.</p>@endforelse
 <p class="hint">Bisher automatisch anonymisiert: {{ $auto }}.</p></div>
<div class="card"><h3>Letzte automatische Bereinigungen</h3>
 @forelse($wartung as $w)<div class="row"><span class="dim">{{ $w->created_at->lokal()->format('d.m.Y H:i') }}</span><span class="t">{{ collect($w->details)->filter()->map(fn($v,$k)=>$k.': '.$v)->implode(', ') }}</span></div>@empty<p class="dim">Noch keine.</p>@endforelse</div>
@endsection

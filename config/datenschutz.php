<?php

/*
 * Aufbewahrungs- und Löschfristen. Die Werte sind übliche Richtwerte und MÜSSEN vom Vorstand, bei den
 * steuerlichen Fristen mit der Steuerberatung, bestätigt werden (siehe docs/DATENSCHUTZ.md). Anpassung per .env.
 */
return [
    // Nachweise werden ab Unterschrift so lange aufbewahrt, danach automatisch samt Unterschrift und Dokument gelöscht.
    'nachweise_fristen' => [
        'sicherheit' => (int) env('DS_SICHERHEIT_JAHRE', 10),  // Voreinstellung: wie Foto/Video
        'hygiene' => (int) env('DS_HYGIENE_JAHRE', 3),
        'foto' => (int) env('DS_FOTO_JAHRE', 10),               // so lange Aufnahmen genutzt werden dürfen, Einwilligung beweisbar halten
    ],
    'widerrufene_nachweise_jahre' => (int) env('DS_WIDERRUF_JAHRE', 3), // Nachweis des Widerrufs und der Reaktion darauf
    // Personen ohne Mitgliedschaft und ohne Aktivität werden nach dieser Zeit anonymisiert (Verjährung 3 Jahre ab Jahresende).
    'person_inaktiv_jahre' => (int) env('DS_PERSON_INAKTIV_JAHRE', 3),
    // Buchungsbelege: gesetzlich 8 Jahre ab Ende des Kalenderjahres (nach Bürokratieentlastungsgesetz IV). Steuerberatung bestätigen lassen.
    'belege_aufbewahrung_jahre' => (int) env('DS_BELEGE_JAHRE', 8),
    'belege_automatisch_loeschen' => (bool) env('DS_BELEGE_AUTOLOESCHEN', false),
    'abgelehnte_antraege_monate' => (int) env('DS_ANTRAEGE_MONATE', 6),
    // Beitrittsanträge ohne Bestätigung der E-Mail-Adresse: 6 Wochen (Voreinstellung). Kündigungsanträge werden nie automatisch gelöscht.
    'unbestaetigte_beitritte_tage' => (int) env('DS_BEITRITT_UNBESTAETIGT_TAGE', 42),
    'offene_nachweise_nach_ablauf_tage' => 60,
    // Abschlussberichte der Projekte enthalten Namen; Datei wird danach gelöscht.
    'abschlussbericht_jahre' => (int) env('DS_ABSCHLUSS_JAHRE', 10),
    'datenschutzprotokoll_jahre' => (int) env('DS_PROTOKOLL_JAHRE', 3),
    'vorstand_benachrichtigung' => env('VORSTAND_BENACHRICHTIGUNG'),
];

<?php

use App\Enums\Funktion as F;

/*
 * Rollen im Verein als Vorlagen. Die Rechte hängen NICHT an der Rolle, sondern an einzeln wählbaren Funktionen je Person.
 * Eine Rolle ist nur eine Ankreuzhilfe (Nutzer › Rolle als Vorlage) und eine Beschreibung. Der Vorstand passt sie an.
 */
return [
    'vorstand1' => [
        'name' => '1. Vorstand',
        'kurz' => 'Vertritt den Verein nach außen und leitet die Vorstandschaft. Entscheidet über Aufnahmen und Austritte, verantwortet Verein und Datenschutz, gibt Vorschläge zur Weiterentwicklung der Verwaltung frei.',
        'aufgaben' => ['Überblick über alle Projekte und ihren Stand', 'Beitrittsanträge und Kündigungen entscheiden', 'Nachweise anstoßen und vor Ort unterschreiben lassen', 'Rechte vergeben, Rückmeldungen und Vorschläge freigeben'],
        'funktionen' => [F::ProjekteVerwalten, F::AufgabenBearbeiten, F::NachweiseSenden, F::VorOrtUnterschreiben, F::MitgliederVerwalten, F::RechteVerwalten, F::FeedbackVerwalten, F::BelegeErfassen],
    ],
    'vorstand2' => [
        'name' => '2. Vorstand',
        'kurz' => 'Vertritt die 1. Vorstandschaft und übernimmt Aufgaben in deren Abwesenheit. Kümmert sich häufig um Organisation, Technik und Datenschutz.',
        'aufgaben' => ['Projekte anlegen, Termine und Aufgaben pflegen', 'Unterweisungen und Erlaubnisse versenden und prüfen', 'Zugänge und Rechte verwalten', 'Löschkonzept und Rückmeldungen im Blick behalten'],
        'funktionen' => [F::ProjekteVerwalten, F::AufgabenBearbeiten, F::NachweiseSenden, F::VorOrtUnterschreiben, F::MitgliederVerwalten, F::RechteVerwalten, F::FeedbackVerwalten, F::BelegeErfassen],
    ],
    'schrift' => [
        'name' => 'Schriftführung',
        'kurz' => 'Führt die Protokolle der Sitzungen und Versammlungen, pflegt die Mitgliederliste und den Schriftverkehr.',
        'aufgaben' => ['Protokolle hochladen und ablegen', 'Beitrittsanträge vorbereiten und Mitglieder pflegen', 'Eigene Aufgaben in Projekten abhaken'],
        'funktionen' => [F::ProtokolleVerwalten, F::MitgliederVerwalten, F::AufgabenBearbeiten, F::BelegeErfassen],
    ],
    'kasse' => [
        'name' => 'Kasse',
        'kurz' => 'Verwaltet Einnahmen und Ausgaben, bezahlt Rechnungen, erstattet Auslagen und bereitet Jahresabschluss und Kassenprüfung mit der Steuerberatung vor.',
        'aufgaben' => ['Rechnungen und E-Rechnungen erfassen und prüfen', 'Rechnungen als bezahlt markieren, Auslagen erstatten', 'Export für die Steuerberatung', 'Eigene Aufgaben in Projekten abhaken'],
        'funktionen' => [F::BelegeErfassen, F::BelegeErstatten, F::AufgabenBearbeiten],
    ],
    'beisitz' => [
        'name' => 'Beisitz',
        'kurz' => 'Unterstützt die Vorstandschaft, übernimmt Verantwortungsbereiche in Projekten (zum Beispiel Bühne, Technik, Kostüm) und hilft bei Veranstaltungen.',
        'aufgaben' => ['Eigene Aufgaben im Verantwortungsbereich abhaken', 'Auslagen als Beleg einreichen', 'Beteiligte vor Ort unterschreiben lassen'],
        'funktionen' => [F::AufgabenBearbeiten, F::BelegeErfassen, F::VorOrtUnterschreiben],
    ],
    'beteiligte' => [
        'name' => 'Projektbeteiligte ohne Vorstandsrolle',
        'kurz' => 'Mitwirkende wie Spielende, Technik und Helfende. Meist ohne Login. Sie bekommen persönliche Einmal-Links per E-Mail für Unterweisung, Foto- und Hygieneerklärung, Minderjährige über ihre Sorgeberechtigten. Mitglied werden oder kündigen geht über öffentliche Links. Wer einen Bereich verantwortet, bekommt ein Login mit der Funktion „Aufgaben bearbeiten“.',
        'aufgaben' => ['Persönlichen Link öffnen, Text lesen, unterschreiben', 'Beitritt beantragen oder kündigen', 'Bei Verantwortung: eigene Aufgaben abhaken'],
        'funktionen' => [],
    ],
];

<?php

/*
 * Kurze Hilfetexte direkt an den Stellen, wo man etwas tut. Sie ersetzen ein Handbuch.
 * Verwendung in Ansichten: <x-hilfe k="schluessel" />. Alle Texte erscheinen gesammelt unter „Hilfe“.
 * Texte kurz halten: was ist das, was passiert danach, worauf achten.
 */
return [
    'texte' => [
        'start' => 'Hier siehst du auf einen Blick das aktive Projekt, deine Aufgaben und was für deine Funktionen ansteht. Dringendes steht zuerst. Ein Klick auf eine Zeile führt dich direkt an die richtige Stelle.',
        'start_meine' => 'Das sind die Aufgaben aus den Bereichen, für die du verantwortlich bist. Mit dem Kästchen hakst du sie ab.',
        'projekte' => 'Ein Projekt ist eine Veranstaltung des Vereins, zum Beispiel das Theater eines Jahres. Projekte einer Reihe teilen sich die Vorlage für Bereiche und Aufgaben.',
        'projekt_neu' => 'Name und Termin genügen. Bereiche und Aufgaben werden aus der Vorlage der Reihe kopiert, die Fälligkeiten rechnen sich vom Termin aus.',
        'projekt_show' => 'Die Projektleitung darf in diesem Projekt Termin, Aufgaben, Beteiligte und Nachweise pflegen und seine Belege ansehen. Bezahlen und Erstatten bleiben bei der Kasse. Alle Fälligkeiten richten sich nach dem Termin. Verschiebst du ihn, rechnen sie sich neu. Ein Bereich bündelt Aufgaben, wer dafür verantwortlich ist, sieht sie auf der Startseite und darf sie abhaken. Bei „Tage vor dem Termin“ heißt 56 acht Wochen vorher, eine negative Zahl wie -14 vierzehn Tage danach. Leer lassen heißt: keine Frist.',
        'projekt_nachweise' => '„unterschrieben ›“ antippen zeigt die Unterschrift. Hier schickst du Beteiligten persönliche Links zum Unterschreiben. Das Senden verschickt sofort E-Mails, vorher fragt die Seite nach. Offene Links gehen erneut raus. Ohne E-Mail-Adresse oder wenn jemand vor dir steht: Knopf „Vor Ort“. Sicherheit und Hygiene gelten je Jahr des Projekttermins, die Fotoerlaubnis je Projekt. Sicherheit braucht nur, wer bei „Mitwirkung“ angehakt ist, Hygiene nur, wer bei „Bewirtung“ angehakt ist.',
        'projekt_beteiligte' => 'Beteiligte sind alle Mitwirkenden dieses Projekts, Mitglieder und Gäste. Nur sie bekommen Einladungen zum Unterschreiben. „Mitwirkung“ (Bühne, Chor, Technik, Aufbau) verlangt die Sicherheitsunterweisung, „Bewirtung“ (Essen und Getränke) die Hygienebelehrung. Die Haken gelten für die Person, also in allen Projekten.',
        'vorlage' => 'Die Vorlage wird bei jedem neuen Projekt dieser Reihe kopiert. Spätere Änderungen betreffen nur neue Projekte, nicht bestehende.',
        'anhaenge' => 'Links zu Fotos und Videos (zum Beispiel ein geteiltes Album) und Dateien zum Projekt. Alle mit Login sehen sie. Fotos nur von Personen veröffentlichen, die die Erlaubnis erteilt haben. Hinzufügen darf, wer das Projekt verwalten oder leiten darf, auch nach dem Abschluss.',
        'abschluss' => 'Prüft vor dem Abschluss, was noch fehlt. Rote Punkte brauchen eine Begründung. Danach entsteht ein PDF-Bericht, und das Projekt ist gesperrt. Wieder öffnen geht mit Grund.',
        'person_nachweise' => 'Alles, was diese Person unterschreiben kann. „Vor Ort“ antippen, das Gerät hinhalten, danach bist du wieder hier und nimmst das Nächste.',
        'nachweise' => 'Stand von Sicherheitsunterweisung und Hygienebelehrung im Jahr. Gezeigt wird, wer an einem Projekt dieses Jahres beteiligt ist; „alle Personen“ zeigt auch die übrigen. Die Foto- und Videoerlaubnis gilt je Projekt und steht auf der Projektseite.',
        'nachweise_texte' => 'Hier legt der Vorstand den Wortlaut fest. Jede Änderung ist eine neue Fassung, schon unterschriebene Nachweise behalten die Fassung, die die Person gesehen hat. Platzhalter wie {projekt_name} werden beim Versand ersetzt.',
        'unterschrift' => 'So geht es: Text und Hinweise lesen, Häkchen setzen, mit Finger oder Maus im Feld unterschreiben, absenden. Danach bekommst du eine E-Mail. Der Link funktioniert nur einmal.',
        'belege' => 'Hier liegen alle Rechnungen und Quittungen. Unbezahlt: noch offen. Privat gezahlt: jemand hat vorgelegt, der Verein schuldet das Geld. Vom Verein bezahlt und erstattet: erledigt.',
        'belege_neu' => 'PDF, Foto oder E-Rechnung hochladen. Papierbelege kannst du am Handy mit „Beleg scannen“ aufnehmen: Ecken prüfen, Seite übernehmen, bei Bedarf weitere Seiten. Bitte hebe das Papier trotzdem auf. Bei XML und PDF gemeinsam ist das XML das rechtsverbindliche Original und die PDF die lesbare Kopie. Bei E-Rechnungen übernimmt die Verwaltung die Angaben nach dem Hochladen aus der Datei, du musst die Felder nicht ausfüllen.',
        'belege_show' => 'Eigene Auslagen erstattet immer eine andere Person mit dieser Funktion (Vier-Augen-Prinzip). Belege werden nie gelöscht, nur storniert. Jede Änderung steht im Verlauf.',
        'protokolle' => 'Protokolle von Vorstandssitzungen und Mitgliederversammlungen. Nicht öffentlich, alle mit Login können lesen. Ändern dürfen nur Personen mit der Funktion „Protokolle“. Entfernte Dateien bleiben im Archiv.',
        'dokumente' => 'Alle übrigen Unterlagen des Vorstands, sortiert in Ordnern. Nicht öffentlich, alle mit Login können lesen. Ändern dürfen nur Personen mit der Funktion „Protokolle“.',
        'beitritte' => 'Anträge erscheinen hier, nachdem die Person ihre E-Mail bestätigt hat. Nimmst du sie auf, steht sie unter Personen und bekommt die Willkommensmail.',
        'kuendigungen' => 'Nach der Satzung ist der Austritt nur zum Quartalsende mit 3 Monaten Frist möglich. Das Austrittsdatum wird vorgeschlagen, du kannst es ändern. Kündigungen werden nie automatisch gelöscht.',
        'personen' => 'Alle Personen, die im Verein vorkommen, mit oder ohne Login. „Gast“ sind Beteiligte ohne Mitgliedschaft. Bei Personen unter 18 gehen Mails an die Sorgeberechtigten.',
        'datenschutz_person' => 'Auskunft: alle gespeicherten Daten als Datei. Löschen: entfernt die Daten unwiderruflich. Muss noch etwas aufbewahrt werden, wird die Person gesperrt und später automatisch gelöscht.',
        'datenschutz' => 'Diese Fristen setzt die Verwaltung täglich automatisch um. Die Werte stehen in der Konfiguration der Anwendung.',
        'nutzer' => 'Hier bekommen Personen einen Login und ihre Funktionen. „Rolle als Vorlage“ setzt die üblichen Haken, danach kannst du jede Funktion einzeln ändern. Das Einmalpasswort wird nur einmal angezeigt und muss beim ersten Anmelden geändert werden. Passen Name und E-Mail zu genau einer Person, wird sie automatisch verknüpft, sonst fragt die Verwaltung nach. Die Verknüpfung vergibt keine Rechte.',
        'willkommen' => 'Dieser Text geht an jedes neue Mitglied, wenn du den Antrag annimmst. Darunter stehen automatisch die gespeicherten Daten und die Links zu Datenschutz und Satzung.',
        'feedback' => 'Fehler werden regelmäßig geprüft und in der Testumgebung behoben. Neue Funktionen entscheidet der Vorstand. Bitte keine Passwörter oder fremden Personendaten eintragen.',
        'feedback_alle' => 'Hier gibst du Vorschläge frei. Auffällige Texte, die wie Anweisungen an ein Computersystem wirken, werden nicht automatisch bearbeitet.',
        'zwei_faktor_code' => 'Den 6-stelligen Code zeigt deine Authenticator-App. Gerät verloren? Gib einen Wiederherstellungscode ein oder bitte den Vorstand, den Zwei-Faktor zurückzusetzen.',
    ],
    'gruppen' => [
        'Start und Projekte' => ['start', 'start_meine', 'projekte', 'projekt_neu', 'projekt_show', 'projekt_beteiligte', 'vorlage', 'anhaenge', 'abschluss'],
        'Nachweise und Unterschriften' => ['projekt_nachweise', 'person_nachweise', 'nachweise', 'nachweise_texte', 'unterschrift'],
        'Belege und Kasse' => ['belege', 'belege_neu', 'belege_show'],
        'Mitglieder' => ['beitritte', 'kuendigungen', 'personen', 'willkommen'],
        'Datenschutz' => ['datenschutz_person', 'datenschutz'],
        'Zugänge und Sonstiges' => ['nutzer', 'zwei_faktor_code', 'protokolle', 'dokumente', 'feedback', 'feedback_alle'],
    ],
];

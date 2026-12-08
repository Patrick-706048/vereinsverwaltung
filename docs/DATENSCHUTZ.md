# Datenschutz und Vorgaben: Entwurf

**Status:** technischer Entwurf zur gemeinsamen Prüfung. **Keine Rechtsberatung.** Alle Rechtsgrundlagen, Fristen und Texte sind Vorschläge und müssen vom Vorstand, bei Bedarf mit Steuerberatung oder Datenschutzberatung, geprüft und freigegeben werden. Die Software kann Datenschutz erleichtern, ersetzt aber nicht die Verantwortung des Vereins.

## 1. Verarbeitungstätigkeiten (Entwurf eines Verzeichnisses nach Art. 30 DSGVO)

| Tätigkeit | Zweck | Daten | Betroffene | Mögliche Rechtsgrundlage (prüfen) | Frist (vorläufig) |
|---|---|---|---|---|---|
| Mitgliederverwaltung | Vereinsverwaltung | Name, E-Mail, Geburtsdatum, Anschrift (nur im Antrag), Mitgliedschaft, Austrittsdatum | Mitglieder, Beitrittswillige | Art. 6 Abs. 1 lit. b (Mitgliedschaft) | bis Austritt, danach nach Löschkonzept |
| Beitritt und Kündigung | Anträge entgegennehmen | Name, E-Mail, Anschrift, Geburtsdatum, ggf. Sorgeberechtigte, Grund, Zeitpunkt der Bestätigung | Antragsteller | lit. b, lit. f | unbestätigt 7 Tage, abgelehnt 6 Monate (einstellbar) |
| Nutzerkonten Vorstand | Zugang zur Verwaltung | Name, E-Mail, Funktionen, Zwei-Faktor | Vorstand, Beisitzer | lit. f | bis Ausscheiden |
| Projekte, Aufgaben | Organisation von Veranstaltungen | Name, Verantwortungsbereich | Beteiligte | lit. f | nach Projektende prüfen |
| Unterweisungen und Belehrungen | Nachweis Sicherheit, Hygiene | Name, Unterschrift, Zeitpunkt, Textfassung | Beteiligte, auch Minderjährige | lit. c oder f (prüfen) | Sicherheit 10 Jahre, Hygiene 3 Jahre nach Unterschrift, danach automatisch gelöscht |
| Foto- und Videoerlaubnis | Einwilligung zu Aufnahmen | Name, Unterschrift, Zeitpunkt, Umfang (auch Web) | Beteiligte, Minderjährige über Sorgeberechtigte | lit. a, widerruflich | 10 Jahre nach Unterschrift, bei Widerruf 3 Jahre danach, dann automatisch gelöscht |
| Belege und Buchführung | Rechnungswesen, Erstattung | Lieferant, Betrag, Datum, ggf. IBAN, Einreicher | Vorstand, Lieferanten | lit. c, lit. b | gesetzliche Fristen (**Steuerberatung**) |
| Protokolle | Dokumentation | Inhalte der Sitzungen, Namen | Vorstand, Mitglieder | lit. f | **zu klären** |
| Technische Protokolle | Sicherheit, Nachvollziehbarkeit | Zeitpunkte, Nutzer, Aktionen (Belege, Auskunft, Löschung) | Nutzer | lit. f | solange nötig |

Empfänger und Dienstleister: Hoster (Webspace, Datenbank, Postfach), Mailserver. Eine Auftragsverarbeitung mit dem Hoster ist abzuschließen oder zu prüfen (Art. 28). Auch Sicherungskopien sind eine eigene Frage (siehe Offene Punkte).

## 2. Technische und organisatorische Maßnahmen (was die Software heute tut)
- Zugang nur mit Anmeldung und **Zwei-Faktor** (Pflicht). Rechte je Funktion, keine pauschalen Rollen. Letzte Rechteverwaltung ist geschützt.
- Einmal-Links statt Konten für Beteiligte: Token nur als Hash gespeichert, 30 Tage gültig, einmal nutzbar, ohne Weitergabe in Verweisköpfen.
- Datensparsamkeit: Anschrift wird nur im Beitrittsantrag erfasst. Minderjährige: Mails gehen an Sorgeberechtigte.
- Beitritt und Kündigung: Bestätigung per E-Mail, Spamschutz, Antworten verraten nicht, ob eine Adresse bekannt ist, unbestätigte Anträge verfallen.
- Dateien (Belege, Unterschriften, PDFs, Protokolle) liegen außerhalb des Webverzeichnisses und werden nur über geprüfte Routen ausgeliefert.
- Unterschriften werden geprüft (Format, Größe, sichtbarer Strich). Dokumente enthalten Textfassung und Zeitpunkt.
- Belege werden nicht gelöscht, sondern storniert, Änderungen stehen im Verlauf, Dateien tragen eine Prüfsumme.
- Sicherheitsheader, `no-store` für sensible Seiten, Sperre nach Fehlversuchen, Passwortregeln.
- Betroffenenrechte: **Auskunft** als Datei je Person, **Löschung** durch Anonymisierung (mit Prüfung der Aufbewahrung), **Berichtigung** in der Personenverwaltung, **Widerruf** von Erlaubnissen. Abrufe und Löschungen werden protokolliert.
- Aufräumbefehl `php artisan datenschutz:aufraeumen` für abgelaufene Anträge und Links. Er anonymisiert nichts von selbst.

## 3. Was die Software nicht erledigt
Datenschutzhinweise (Art. 13) und Einwilligungstexte schreiben, den Wortlaut der Nachweise festlegen, Fristen bestimmen, Auftragsverarbeitung abschließen, Mitarbeitende und Vorstand verpflichten, Datenpannen melden (Frist beachten), Löschkonzept beschließen.

## 4. Löschfristen, die die Software automatisch umsetzt
Täglich einmal (ohne Cronjob, beim ersten Aufruf des Tages, zusätzlich als `php artisan datenschutz:aufraeumen`). Werte in `config/datenschutz.php`, überschreibbar per `.env`. Alle Werte sind **übliche Richtwerte und vom Vorstand zu bestätigen**.

| Daten | Frist | Aktion |
|---|---|---|
| Unbestätigte Beitrittsanträge (E-Mail nicht bestätigt) | 6 Wochen (Voreinstellung) | löschen |
| Kündigungsanträge | nie automatisch (Voreinstellung), müssen immer vom Vorstand bearbeitet werden, auch unbestätigte | nur manuell |
| Abgelehnte Beitrittsanträge | 6 Monate nach Entscheidung | löschen |
| Abgelaufene, nie unterschriebene Einmal-Links | 60 Tage nach Ablauf | löschen |
| Sicherheitsunterweisung (Nachweis, Unterschrift, PDF) | 10 Jahre nach Unterschrift (Voreinstellung, wie Foto) | automatisch löschen |
| Hygienebelehrung | 3 Jahre nach Unterschrift (Verjährungsfrist, Richtwert) | automatisch löschen |
| Foto- und Videoerlaubnis | 10 Jahre nach Unterschrift, bei Widerruf 3 Jahre danach | automatisch löschen |
| Personen, die kein Mitglied sind und seit 3 Jahren nichts mehr erlebt haben (Austritt, Projekt, Unterschrift) | 3 Jahre Inaktivität, solange kein Nachweis mehr aufbewahrt werden muss | automatisch anonymisieren |
| Buchungsbelege | 8 Jahre ab Jahresende (gesetzliche Frist, **mit Steuerberatung bestätigen**) | zunächst nur melden, automatisches Löschen per Einstellung zuschaltbar |
| Datenschutzprotokoll | 3 Jahre | löschen |
| Sitzungsprotokolle | keine automatische Frist | Vorstand entscheidet |

Mitglieder werden nie automatisch gelöscht: Mit dem Austrittsdatum werden sie zu Gästen, und nach 3 Jahren ohne Aktivität greift die Regel für Personen. Jede automatische Bereinigung steht im Datenschutzprotokoll. Der Vorstand kann eine Mail mit den Zahlen (ohne Namen) erhalten.

## 4a. Löschung auf Antrag (Art. 17 DSGVO) und Sperre (Art. 18)
In der Verwaltung unter Personen › Person › Datenschutz › Löschen. Ablauf:
1. Identität der anfragenden Person prüfen, Kästchen bestätigen.
2. Ist die Person noch Mitglied: nicht möglich, zuerst Mitgliedschaft beenden.
3. Muss nichts aufbewahrt werden: sofort anonymisieren (Name, E-Mail, Geburtsdatum, Unterschriften, Dokumente, Anträge), Bestätigung per Mail.
4. Läuft noch eine Aufbewahrungsfrist (Nachweise): Person wird **gesperrt** (keine Mails, keine neuen Nachweise), Bestätigung nennt das Fristende, nach Fristende **löscht die tägliche Bereinigung automatisch**.
5. Jede Löschung und Sperre steht im Datenschutzprotokoll.
Nicht automatisch erfasst und von Hand zu prüfen: Fotos auf der Website, Newsletter-Systeme, Erwähnungen in Protokollen, von der Person eingereichte Belege (gesetzliche Fristen).

## 5. Satzungsregeln (einstellbar)
Die Verwaltung bildet einige Regeln der Satzung ab. Die Voreinstellungen stammen vom Pilotverein und stehen in `config/verein.php`, sie lassen sich per `.env` ändern (`KUENDIGUNG_FRIST_MONATE`, `AUSTRITT_NUR_ZUM_QUARTALSENDE`, `MINDESTALTER`, `JUGENDLICH_BIS`). **Jeder Verein muss sie mit der eigenen Satzung abgleichen.**
- Jugendliche Mitglieder und Mindestalter, Mitunterzeichnung der Erziehungsberechtigten bei Minderjährigen.
- Austritt: Frist und Termin (zum Beispiel nur zum Quartalsende). Die Software schlägt aus dem Eingang das frühestmögliche Datum vor, die Entscheidung bleibt beim Vorstand.
- Schriftform: Das digitale Formular ist **Textform**. Verlangt die Satzung „schriftlich“ (Unterschrift), ist zu klären, ob Textform genügt. Üblicher Weg ist eine Satzungsänderung auf Textform.

## 6. Offene Punkte, die jeder Verein vor dem Echtbetrieb klären sollte
1. Texte: Datenschutzhinweise (Art. 13) der Website und der Verwaltung, Einwilligungstexte, Willkommensmail, Beitrittsformular. Wortlaut festlegen, Pflichtangaben prüfen. Zuständige Aufsichtsbehörde richtig nennen (Bundesland des Vereinssitzes).
2. Fristen: Voreinstellungen oben sind Richtwerte. Aufbewahrung der Belege mit der Steuerberatung bestätigen, dann automatisches Löschen zuschalten.
3. Hygiene und Sicherheitsunterweisung: Pflicht zur Belehrung ehrenamtlich Tätiger bei der zuständigen Stelle klären.
4. Auftragsverarbeitung mit dem Hoster (Art. 28) und Mailversand (SPF, DKIM, DMARC).
5. Sicherungen: Ziel, das dem Verein gehört, mit Verschlüsselung. Nicht auf privaten Geräten Einzelner.
6. Datenpannen: Vorgehen und Zuständigkeiten, Vertraulichkeit im Vorstand.
7. Bestehende Fotos auf der Website: Einwilligungen prüfen.
8. Ob ein Datenschutzbeauftragter nötig ist, hängt von der Zahl der Personen ab, die ständig mit Daten arbeiten (Schwelle im BDSG), und ist vom Verein zu prüfen.
9. Fachliche Prüfung vor dem Echtbetrieb.

## Ergänzungen: Verknüpfung, abgelehnte Erlaubnis, Abschlussbericht
- Ein Login kann mit einer Person verknüpft sein. Die Verknüpfung vergibt keine Rechte, steht in der Auskunft und wird beim Anonymisieren gelöst. Wer Rechte verwaltet, sieht dabei Name und E-Mail der noch nicht verknüpften Personen.
- Eine nicht erteilte Foto- und Videoerlaubnis wird mit Zeitpunkt und Name festgehalten (ohne Unterschrift). Sie wird erst mit der Person gelöscht.
- Der Abschlussbericht eines Projekts enthält Namen und Stand der Nachweise sowie die Belege. Nur wer Projekte verwaltet, kann ihn laden. Die Datei wird nach 10 Jahren gelöscht (`DS_ABSCHLUSS_JAHRE`). Beim Anonymisieren einer Person wird ein vorhandener Bericht **nicht** geändert; ob das genügt, muss der Verein prüfen.

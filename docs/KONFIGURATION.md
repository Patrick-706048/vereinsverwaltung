# Konfiguration

Alle Einstellungen stehen in der Datei `.env` auf dem Server. Danach `php artisan config:cache`. Die Voreinstellungen stammen vom Pilotverein und sind **Richtwerte**, die dein Verein mit Satzung und Beratung abgleichen muss.

## Verein
| Variable | Bedeutung |
|---|---|
| `VEREIN_NAME` | Name des Vereins, erscheint in Mails und Fußzeile |
| `VEREIN_WEBSITE` | Adresse der Vereinswebsite |
| `VEREIN_KONTAKT` | E-Mail-Adresse für Rückfragen, in Mails und Fußzeile |
| `VEREIN_IMPRESSUM_URL` | Link zum Impressum |
| `BEITRITT_DATENSCHUTZ_URL` | Link zur Datenschutzerklärung (Beitrittsformular, Fußzeile) |
| `BEITRITT_SATZUNG_URL` | Link zur Satzung |
| `BEITRITT_HINWEIS` | Zusatztext im Beitrittsformular (z. B. zum Beitrag) |
| `VORSTAND_BENACHRICHTIGUNG` | Adresse für die tägliche Zusammenfassung der Wartung (ohne Namen), leer = aus |

## Satzungsregeln (`config/verein.php`)
| Variable | Voreinstellung | Bedeutung |
|---|---|---|
| `KUENDIGUNG_FRIST_MONATE` | 3 | Frist für den Austritt |
| `AUSTRITT_NUR_ZUM_QUARTALSENDE` | true | Austritt nur zum Quartalsende |
| `MINDESTALTER` | 7 | Mindestalter beim Beitritt |
| `JUGENDLICH_BIS` | 15 | bis zu diesem Alter „jugendliches Mitglied“ |

Unter 18 Jahren wird die Zustimmung der Erziehungsberechtigten verlangt, die Bestätigungsmail geht an sie. Verlangt deine Satzung Schriftform, siehe [DATENSCHUTZ.md](DATENSCHUTZ.md), Abschnitt 5.

## Fristen (`config/datenschutz.php`)
| Variable | Voreinstellung | Bedeutung |
|---|---|---|
| `DS_SICHERHEIT_JAHRE` | 10 | Aufbewahrung Sicherheitsunterweisung ab Unterschrift |
| `DS_HYGIENE_JAHRE` | 3 | Aufbewahrung Hygienebelehrung |
| `DS_FOTO_JAHRE` | 10 | Aufbewahrung Foto- und Videoerlaubnis |
| `DS_WIDERRUF_JAHRE` | 3 | Aufbewahrung nach Widerruf einer Erlaubnis |
| `DS_PERSON_INAKTIV_JAHRE` | 3 | Anonymisierung inaktiver Nichtmitglieder |
| `DS_BELEGE_JAHRE` | 8 | Aufbewahrung Belege (mit der Steuerberatung bestätigen) |
| `DS_BELEGE_AUTOLOESCHEN` | false | Belege nach Fristende automatisch löschen (sonst nur melden) |
| `DS_ANTRAEGE_MONATE` | 6 | abgelehnte Beitrittsanträge |
| `DS_BEITRITT_UNBESTAETIGT_TAGE` | 42 | unbestätigte Beitrittsanträge (Kündigungen werden **nie** automatisch gelöscht) |
| `DS_PROTOKOLL_JAHRE` | 3 | Datenschutzprotokoll |

Die Bereinigung läuft einmal täglich beim ersten Aufruf der Seite, ohne Cronjob. Manuell: `php artisan datenschutz:aufraeumen --trocken` zeigt nur die Zahlen.

## Anmeldung und Sitzung
| Variable | Voreinstellung | Bedeutung |
|---|---|---|
| `SESSION_LIFETIME` | 10080 | Minuten Leerlauf (7 Tage), verlängert sich bei jedem Aufruf |
| `SESSION_ABSOLUT_TAGE` | 30 | spätestens dann neue Anmeldung mit Zwei-Faktor |
| `SESSION_SECURE_COOKIE` | | in Produktion `true` |

## Rückmeldefunktion (optional)
`FEEDBACK_API_TOKEN` schaltet die Schnittstelle für eine automatische Durchsicht frei. Leer lassen, wenn du sie nicht nutzt. Regeln und Sicherheit: [FEEDBACK.md](FEEDBACK.md).

## Texte
- **Nachweise** (Wortlaut von Unterweisung, Foto-Erlaubnis, Hygiene): in der Verwaltung unter Nachweise › Texte. Es gibt nur Platzhalter, den Wortlaut legt der Vorstand fest.
- **Hilfetexte** an den Stellen: `config/hilfe.php`.
- **Rollen-Vorlagen**: `config/rollen.php`.
- **Mails**: `resources/views/mail/`.

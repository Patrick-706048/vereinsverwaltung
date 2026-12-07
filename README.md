# Vereinsverwaltung

Eine freie Webanwendung (PHP, Laravel) für **gemeinnützige Vereine in Deutschland**, die ihre Vorstandsarbeit an einem Ort bündeln wollen, ohne einen Bezahldienst zu brauchen. Sie läuft auf einem gewöhnlichen Shared Webspace und ist von Anfang an auf **Datenschutz (DSGVO)**, Nachvollziehbarkeit und einfache Bedienung ausgelegt. Entstanden im Vorstand eines Theatervereins, bewusst vereinsneutral gebaut.

> **Status:** produktiv beim Pilotverein, Version 0.x. Kein Ersatz für Rechtsberatung: Texte, Fristen und Satzungsregeln muss jeder Verein selbst prüfen (siehe [docs/DATENSCHUTZ.md](docs/DATENSCHUTZ.md)).

## Was sie kann
- **Projekte** (z. B. ein Sommerfest oder ein Theaterstück) mit Verantwortungsbereichen, Aufgaben und Vorlagen. Fälligkeiten sind relativ zum Termin und rechnen sich beim Verschieben neu.
- **Nachweise** per Einmal-Link mit digitaler Unterschrift: Sicherheitsunterweisung (pro Kalenderjahr), Foto- und Videoerlaubnis (pro Projekt), Hygienebelehrung. Auch **vor Ort** auf dem Tablet. Minderjährige: Mails gehen an die Sorgeberechtigten. Mit Kopie als PDF.
- **Belege** hochladen mit vier Status (unbezahlt, privat gezahlt, vom Verein bezahlt, erstattet), Vier-Augen-Prinzip beim Erstatten, **E-Rechnungen** (XRechnung, ZUGFeRD), Export für die Steuerberatung.
- **Beitritt und Kündigung** über öffentliche Links mit E-Mail-Bestätigung, Satzungsregeln einstellbar.
- **Protokolle** (nicht öffentlich), **Personenverwaltung** mit Auskunft und Löschung nach DSGVO, automatische **Aufbewahrungs- und Löschfristen**.
- **Rechte je Funktion** statt fester Rollen, Zwei-Faktor-Anmeldung Pflicht, 7 Tage Sitzung mit Erneuerung.
- **Startseite** mit dem aktiven Projekt, eigenen Aufgaben und den nächsten Schritten je Funktion.
- **Kurze Hilfe** an der Stelle (ⓘ) statt eines Handbuchs, heller und dunkler Modus, für Handy, Tablet und Laptop.
- **Rückmeldefunktion** für Nutzer, optional mit einer KI-gestützten Durchsicht (siehe [docs/FEEDBACK.md](docs/FEEDBACK.md)).

## Schnellstart zum Ausprobieren
```
composer install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite && php artisan migrate:fresh --seed
php artisan serve
```
Die Testnutzer stehen im Seeder (`anna@example.test`, alle Funktionen; Passwort und Authenticator-Schlüssel gelten nur für Testdaten). Der Seeder verweigert sich in Produktion. Tests: `php artisan test`.

## Für den eigenen Verein
1. [docs/INSTALLATION.md](docs/INSTALLATION.md): Schritt für Schritt auf Shared Webspace oder eigenem Server.
2. [docs/KONFIGURATION.md](docs/KONFIGURATION.md): alle Einstellungen (Vereinsname, Satzungsregeln, Fristen, Mail).
3. [docs/BETRIEB.md](docs/BETRIEB.md): Updates, Sicherung, Sicherheit.
4. [docs/DATENSCHUTZ.md](docs/DATENSCHUTZ.md): Verarbeitungsverzeichnis-Entwurf, Maßnahmen, Löschfristen, offene Punkte zum Klären.
5. [docs/ROLLEN.md](docs/ROLLEN.md): Funktionen und Vorlagen für die Vorstandsämter.

Weitere Unterlagen: [Anforderungen](docs/ANFORDERUNGEN.md), [Testpersonen für Bedienbarkeit](docs/personas/README.md), [Mitwirken](CONTRIBUTING.md), [Sicherheitslücken melden](SECURITY.md).

## Grundsätze
- Keine Zugangsdaten, Datenbanken oder echten Personendaten im Repository (siehe `.gitignore`).
- Datensparsam: nur der Vorstand hat ein Konto, alle anderen handeln über Einmal-Links.
- Kein Dienst im Hintergrund nötig (kein Cronjob, kein Docker in der Produktion).
- Zahlen kommen aus Berechnungen, nie aus Schätzungen.

## Lizenz
[GNU Affero General Public License v3.0 oder neuer](LICENSE) (AGPL-3.0-or-later). Du darfst die Software nutzen, anpassen und weitergeben. Wer eine veränderte Fassung über das Netz für andere betreibt, muss ihnen den Quellcode dieser Fassung anbieten. Ohne Gewährleistung.

© 2026 die Mitwirkenden

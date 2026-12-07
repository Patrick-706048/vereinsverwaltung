# Betrieb

## Umgebungen
| | Test | Produktion |
|---|---|---|
| Ort | eigener Rechner oder Heimserver, nur intern | Shared Webspace oder Server des Vereins |
| Daten | erfunden (Seeder) | echt |
| Datenbank | MariaDB (wie beim Hoster) | MySQL des Hosters |
| Mail | Mailpit fängt alles ab | SMTP des Hosters, eigenes Postfach |

## Anforderungen
PHP 8.3 oder neuer mit `pdo_mysql`, `mbstring`, `xml`, `curl`, `zip`, `gd`, `intl`, `fileinfo`, `openssl`. Der Pilotverein betreibt die App auf einem Shared Webspace (STRATO, PHP 8.5, SSH mit PHP-Befehlszeile). Composer ist dort nicht vorhanden: `vendor/` wird lokal gebaut und hochgeladen.

## Erstinstallation auf dem Webspace
1. Beim Hoster: Subdomain anlegen (z. B. `verwaltung.<domain>`), eigene Datenbank, Postfach für den Mailversand, eigenen SFTP-Zugang nur für den Ordner der App. Als Document Root der Subdomain **`public`** des App-Ordners einstellen. Alles außer `public/` liegt dadurch nicht im Web.
2. Lokal: `composer install --no-dev --optimize-autoloader`, `php artisan config:clear`.
3. Per SFTP hochladen (ohne `.env`, `.git`, `tests`, `storage/*`, `database/*.sqlite`).
4. Auf dem Server `.env` anlegen (Vorlage `.env.example`): `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://…`, Datenbank, Mail (SMTP), `VEREIN_NAME`, Beitritt-Links. `php artisan key:generate`.
5. `php artisan migrate --force`, `php artisan storage:link` ist **nicht** nötig (Dateien bleiben privat in `storage/app/private`).
6. Ersten Nutzer anlegen: `php artisan verwaltung:erster-nutzer "Name" mail@beispiel.de --rolle=vorstand1` (Einmalpasswort, Pflichtwechsel und Zwei-Faktor beim ersten Login). Den Seeder **nie** in Produktion ausführen, er verweigert es.
7. Mails: SPF und DKIM für die Absenderdomain setzen, sonst landen Unterschriftslinks im Spam (hat die Domain DMARC `p=reject`, sind SPF oder DKIM Pflicht).

## Updates einspielen
1. Sicherung der Datenbank und von `storage/app/private`.
2. Lokal Tests laufen lassen (`php artisan test`), Stand taggen.
3. Dateien hochladen, `php artisan migrate --force`, `php artisan config:cache`.
4. Anmeldung, Projektseite und eine Testunterschrift prüfen.

## Sicherung
- Datenbank-Dump und `storage/app/private` (Belege, Unterschriften, PDFs, Protokolle) regelmäßig an einen Ort holen, der dem Verein gehört (verschlüsselt). Diese Daten sind personenbezogen: nicht in die Cloud, nicht ins Repository.
- Wiederherstellung einmal im Test probieren.

## Sicherheit
- Login nur für den Vorstand, Zwei-Faktor ist Pflicht. Eine Anmeldung gilt 7 Tage Leerlauf und verlängert sich bei jedem Aufruf (gleitend), spätestens nach 30 Tagen seit der Anmeldung ist eine neue Anmeldung mit Zwei-Faktor nötig (`SESSION_LIFETIME=10080`, `SESSION_ABSOLUT_TAGE=30`). Gesperrte Konten und geänderte Passwörter beenden laufende Sitzungen sofort. Auf dem Webspace `SESSION_SECURE_COOKIE=true` setzen (nur über HTTPS). Alle anderen handeln über Einmal-Links (Token nur als Hash gespeichert, 30 Tage gültig, einmal nutzbar).
- Öffentlich erreichbar sind nur `/beitritt` (mit Spamschutz) und `/u/{token}`. Alles andere verlangt Anmeldung.
- Uploads liegen außerhalb des Webverzeichnisses und werden nur über geprüfte Routen ausgeliefert.
- Keine Zugangsdaten im Repository. `.env` gehört nur auf den Server.
- Sicherheitsheader und `no-store` für sensible Seiten sind gesetzt.

## Offen für den Betrieb
- Text-Wortlaut der Nachweise legt der Vorstand fest (Menü Nachweise › Texte).
- Mail-Postfach und SPF/DKIM für den Versand.
- Aufbewahrungsfristen mit der Steuerberatung klären (Belege), Löschkonzept für Unterschriften.

# Installation

Diese Anleitung gilt für einen **Shared Webspace** (getestet bei STRATO) und sinngemäß für jeden Server mit PHP.

## Voraussetzungen
- PHP **8.3 oder neuer** mit `pdo_mysql`, `mbstring`, `xml`, `curl`, `zip`, `gd`, `intl`, `fileinfo`, `openssl`
- MySQL oder MariaDB, eine eigene leere Datenbank
- Eine **Subdomain** mit HTTPS (z. B. `verwaltung.deinverein.de`), deren Document Root auf den Ordner `public` der App zeigt
- Ein **Postfach** mit SMTP-Zugang für den Versand (Einmal-Links, Bestätigungen)
- Zugang per SSH/SFTP. Ist auf dem Hoster PHP in der Befehlszeile verfügbar, reichen Upload und `php artisan`. Composer muss dort **nicht** vorhanden sein.
- Auf deinem Rechner: PHP 8.3+, Composer, Git

## 1. Beim Hoster vorbereiten
1. Subdomain anlegen. **Document Root auf `<App-Ordner>/public`** stellen. Nur dieser Ordner ist dann von außen erreichbar, `.env`, `storage` und `vendor` liegen darüber.
2. HTTPS-Zertifikat für die Subdomain aktivieren (bei vielen Hostern automatisch, kann etwas dauern). Die App leitet HTTP außerhalb des Heimnetzes auf HTTPS um.
3. Datenbank anlegen (Name, Benutzer, Passwort, Host notieren).
4. Postfach anlegen, z. B. `verwaltung@deinverein.de`.
5. **Mail-Authentifizierung:** SPF-Eintrag der Domain auf den Mailserver des Hosters setzen, DKIM aktivieren, wenn angeboten. Hat die Domain DMARC mit `reject`, sind SPF oder DKIM Pflicht, sonst gehen die Unterschriftslinks verloren.

### Ohne eigene Subdomain (Unterordner)
Reicht das Zertifikat des Hosters nicht für eine Subdomain, kann die App unter `https://deinverein.de/verwaltung` laufen. Dafür liegt die App **außerhalb** des Webverzeichnisses, und im Webverzeichnis entsteht ein Ordner `verwaltung` mit dem Inhalt von `public/` (`.htaccess`, `css`, `favicon.ico`, `robots.txt`) und einer `index.php`, deren Pfade auf die App zeigen und die `$app->usePublicPath(__DIR__);` aufruft. In der `.env`: `APP_URL=https://deinverein.de/verwaltung`, `SESSION_PATH=/verwaltung`, `SESSION_COOKIE=verwaltung_sitzung`.

**Nachteil:** Die Verwaltung teilt sich die Adresse mit der Website. Schadcode auf der Website könnte im Browser eines angemeldeten Nutzers Aktionen auslösen. Wo möglich, ist eine eigene Subdomain vorzuziehen. Halte die Website aktuell.

## 2. Bauen und hochladen
```
git clone <dieses Repository> verwaltung && cd verwaltung
composer install --no-dev --optimize-autoloader
```
Alles außer `.git`, `tests`, `docs`, `.env` und `database/*.sqlite` in den App-Ordner auf dem Server hochladen. Lege die Ordner `storage/framework/{cache/data,sessions,views}`, `storage/logs`, `storage/app/private` und `bootstrap/cache` an, falls sie fehlen. Rechte: App-Ordner und `public` `755`, `storage` und `.env` nur für dich (`700`/`600`).

## 3. Einstellungen (`.env`)
Vorlage ist `.env.example`. Mindestens:
```
APP_ENV=production
APP_DEBUG=false
APP_URL=https://verwaltung.deinverein.de
APP_LOCALE=de
APP_TIMEZONE=Europe/Berlin
DB_CONNECTION=mariadb        # bei MySQL: mysql
DB_HOST=...  DB_DATABASE=...  DB_USERNAME=...  DB_PASSWORD="..."
SESSION_SECURE_COOKIE=true
MAIL_MAILER=smtp  MAIL_SCHEME=smtps  MAIL_HOST=...  MAIL_PORT=465
MAIL_USERNAME=...  MAIL_PASSWORD="..."  MAIL_FROM_ADDRESS=...
VEREIN_NAME="Name des Vereins e.V."
```
Alles Weitere (Satzungsregeln, Fristen, Links zu Impressum und Datenschutz) steht in [KONFIGURATION.md](KONFIGURATION.md). Dann auf dem Server im App-Ordner:
```
php artisan key:generate
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

## 4. Ersten Nutzer anlegen
```
php artisan verwaltung:erster-nutzer "Vorname Nachname" name@beispiel.de --rolle=vorstand1
```
Der Befehl zeigt ein Einmalpasswort. Beim ersten Login wird ein neues Passwort verlangt und die Zwei-Faktor-Anmeldung (Authenticator-App) eingerichtet. Weitere Nutzer legt dieser Nutzer in der Verwaltung unter „Nutzer“ an, die Rollenvorlagen findest du in [ROLLEN.md](ROLLEN.md). **Den Seeder nie in Produktion ausführen.**

## 5. Prüfen
1. `https://…/up` antwortet mit 200, die Anmeldeseite lädt über HTTPS.
2. Anmelden, Zwei-Faktor einrichten, ein Testprojekt anlegen.
3. Einen Nachweis an die eigene Adresse senden und prüfen, ob die Mail im Posteingang landet (nicht im Spam).
4. Im Menü Hilfe die Hinweise lesen, unter Nachweise › Texte den Wortlaut festlegen.

## Updates
Siehe [BETRIEB.md](BETRIEB.md). Kurz: Datenbank sichern, neuen Stand hochladen (`.env` und `storage/app` nicht überschreiben), `php artisan migrate --force`, Caches neu bauen.

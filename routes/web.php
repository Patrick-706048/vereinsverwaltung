<?php

use App\Http\Controllers\BeitrittController;
use App\Http\Controllers\BelegController;
use App\Http\Controllers\ProtokollController;
use App\Http\Controllers\DatenschutzController;
use App\Http\Controllers\FeedbackController;
use App\Http\Controllers\HilfeController;
use App\Http\Controllers\KuendigungController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\NachweisController;
use App\Http\Controllers\NutzerController;
use App\Http\Controllers\UnterschriftController;
use App\Http\Controllers\PasswortController;
use App\Http\Controllers\PersonController;
use App\Http\Controllers\ProjektController;
use App\Http\Controllers\StartController;
use App\Http\Controllers\VorlageController;
use App\Http\Controllers\WillkommenController;
use App\Http\Controllers\ZweiFaktorController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('start')); // relativ zur App, auch in einem Unterordner
Route::get('/beitritt', [BeitrittController::class, 'formular'])->name('beitritt.formular');
Route::post('/beitritt', [BeitrittController::class, 'absenden'])->name('beitritt.absenden')->middleware('throttle:5,1');
Route::get('/beitritt/bestaetigen/{token}', [BeitrittController::class, 'bestaetigen'])->name('beitritt.bestaetigen')->middleware('throttle:20,1');
Route::get('/kuendigung', [KuendigungController::class, 'formular'])->name('kuendigung.formular');
Route::post('/kuendigung', [KuendigungController::class, 'absenden'])->name('kuendigung.absenden')->middleware('throttle:5,1');
Route::get('/kuendigung/bestaetigen/{token}', [KuendigungController::class, 'bestaetigen'])->name('kuendigung.bestaetigen')->middleware('throttle:20,1');
Route::get('/u/{token}', [UnterschriftController::class, 'zeigen'])->name('unterschrift.zeigen')->middleware('throttle:30,1');
Route::post('/u/{token}', [UnterschriftController::class, 'absenden'])->name('unterschrift.absenden')->middleware('throttle:10,1');
Route::get('/anmelden', [LoginController::class, 'formular'])->name('login')->middleware('guest');
Route::post('/anmelden', [LoginController::class, 'anmelden'])->middleware(['guest', 'throttle:anmelden']);
Route::post('/abmelden', [LoginController::class, 'abmelden'])->name('logout')->middleware('auth');

Route::middleware('guest')->group(function () {
    Route::get('/zwei-faktor', [ZweiFaktorController::class, 'codeFormular'])->name('zf.code');
    Route::post('/zwei-faktor', [ZweiFaktorController::class, 'codePruefen'])->middleware('throttle:code');
});
Route::middleware(['auth', 'auth.session', 'sitzung'])->group(function () {
    Route::get('/zwei-faktor/einrichten', [ZweiFaktorController::class, 'einrichtenFormular'])->name('zf.einrichten');
    Route::post('/zwei-faktor/einrichten', [ZweiFaktorController::class, 'einrichtenBestaetigen'])->middleware('throttle:6,1');
});

Route::middleware(['auth', 'auth.session', 'sitzung'])->group(function () {
    Route::get('/passwort', [PasswortController::class, 'formular'])->name('passwort.aendern');
    Route::put('/passwort', [PasswortController::class, 'aendern'])->middleware('throttle:6,1');
    Route::post('/passwort/andere-abmelden', [PasswortController::class, 'andereAbmelden'])->name('passwort.andere')->middleware('throttle:6,1');
});

Route::middleware(['auth', 'auth.session', 'sitzung', 'zf'])->group(function () {
    Route::get('/belege', [BelegController::class, 'index'])->name('belege.index');
    Route::get('/belege/neu', [BelegController::class, 'neu'])->name('belege.neu');
    Route::get('/belege/export', [BelegController::class, 'csv'])->name('belege.csv');
    Route::post('/belege', [BelegController::class, 'speichern'])->name('belege.speichern');
    Route::get('/belege/{beleg}', [BelegController::class, 'show'])->name('belege.show');
    Route::get('/belege/{beleg}/datei', [BelegController::class, 'datei'])->name('belege.datei');
    Route::get('/belege/{beleg}/lesekopie', [BelegController::class, 'lesekopie'])->name('belege.lesekopie');
    Route::put('/belege/{beleg}', [BelegController::class, 'aendern'])->name('belege.aendern');
    Route::patch('/belege/{beleg}/status', [BelegController::class, 'status'])->name('belege.status');
    Route::post('/belege/{beleg}/storno', [BelegController::class, 'storno'])->name('belege.storno');
    Route::get('/kuendigungen', [KuendigungController::class, 'index'])->name('kuendigungen.index');
    Route::post('/kuendigungen/{kuendigung}', [KuendigungController::class, 'entscheiden'])->name('kuendigungen.entscheiden');
    Route::get('/willkommen', [WillkommenController::class, 'zeigen'])->name('willkommen.zeigen');
    Route::post('/willkommen', [WillkommenController::class, 'speichern'])->name('willkommen.speichern');
    Route::get('/datenschutz', [DatenschutzController::class, 'uebersicht'])->name('datenschutz.uebersicht');
    Route::get('/personen/{person}/datenschutz', [DatenschutzController::class, 'seite'])->name('datenschutz.person');
    Route::get('/personen/{person}/auskunft', [DatenschutzController::class, 'export'])->name('datenschutz.export');
    Route::post('/personen/{person}/anonymisieren', [DatenschutzController::class, 'anonymisieren'])->name('datenschutz.anonymisieren');
    Route::get('/beitritte', [BeitrittController::class, 'index'])->name('beitritte.index');
    Route::post('/beitritte/{antrag}', [BeitrittController::class, 'entscheiden'])->name('beitritte.entscheiden');
    Route::get('/dokumente', [ProtokollController::class, 'dokumente'])->name('dokumente.index');
    Route::post('/dokumente/ordner', [ProtokollController::class, 'ordnerAnlegen'])->name('ordner.anlegen');
    Route::put('/dokumente/ordner/{ordner}', [ProtokollController::class, 'ordnerAendern'])->name('ordner.aendern');
    Route::delete('/dokumente/ordner/{ordner}', [ProtokollController::class, 'ordnerLoeschen'])->name('ordner.loeschen');
    Route::get('/protokolle', [ProtokollController::class, 'index'])->name('protokolle.index');
    Route::post('/protokolle', [ProtokollController::class, 'speichern'])->name('protokolle.speichern');
    Route::get('/protokolle/{protokoll}/datei', [ProtokollController::class, 'datei'])->name('protokolle.datei');
    Route::put('/protokolle/{protokoll}', [ProtokollController::class, 'aendern'])->name('protokolle.aendern');
    Route::delete('/protokolle/{protokoll}', [ProtokollController::class, 'loeschen'])->name('protokolle.loeschen');
    Route::get('/personen', [PersonController::class, 'index'])->name('personen.index');
    Route::post('/personen', [PersonController::class, 'anlegen'])->name('personen.anlegen');
    Route::get('/personen/{person}', [PersonController::class, 'bearbeiten'])->name('personen.bearbeiten');
    Route::put('/personen/{person}', [PersonController::class, 'aendern'])->name('personen.aendern');
    Route::post('/projekte/{projekt}/beteiligte', [PersonController::class, 'beteiligen'])->name('beteiligte.hinzu');
    Route::patch('/projekte/{projekt}/beteiligte/{person}', [PersonController::class, 'aufgabenfeld'])->name('beteiligte.haken');
    Route::delete('/projekte/{projekt}/beteiligte/{person}', [PersonController::class, 'entfernen'])->name('beteiligte.weg');
    Route::get('/nachweise', [NachweisController::class, 'uebersicht'])->name('nachweise.uebersicht');
    Route::get('/nachweise/texte', [NachweisController::class, 'texte'])->name('nachweise.texte');
    Route::post('/nachweise/texte/{art}', [NachweisController::class, 'texteSpeichern'])->name('nachweise.texte.speichern');
    Route::post('/projekte/{projekt}/nachweise/senden', [NachweisController::class, 'senden'])->name('nachweise.senden');
    Route::get('/nachweise/person/{person}', [NachweisController::class, 'person'])->name('nachweise.person');
    Route::post('/nachweise/vor-ort', [NachweisController::class, 'vorOrtAnlegen'])->name('vorort.anlegen');
    Route::get('/nachweise/{nachweis}/vor-ort', [NachweisController::class, 'vorOrtFormular'])->name('vorort.formular');
    Route::post('/nachweise/{nachweis}/vor-ort', [NachweisController::class, 'vorOrtAbsenden'])->name('vorort.absenden');
    Route::get('/nachweise/{nachweis}', [NachweisController::class, 'show'])->name('nachweise.show')->whereNumber('nachweis');
    Route::delete('/nachweise/{nachweis}', [NachweisController::class, 'entfernen'])->name('nachweise.entfernen')->whereNumber('nachweis');
    Route::get('/nachweise/{nachweis}/dokument', [NachweisController::class, 'dokument'])->name('nachweise.dokument');
    Route::patch('/nachweise/{nachweis}/widerruf', [NachweisController::class, 'widerruf'])->name('nachweise.widerruf');
    Route::get('/nutzer', [NutzerController::class, 'index'])->name('nutzer.index');
    Route::post('/nutzer', [NutzerController::class, 'anlegen'])->name('nutzer.anlegen');
    Route::patch('/nutzer/{user}/person', [NutzerController::class, 'person'])->name('nutzer.person');
    Route::patch('/nutzer/{user}/funktionen', [NutzerController::class, 'funktionen'])->name('nutzer.funktionen');
    Route::post('/nutzer/{user}/rolle', [NutzerController::class, 'rolle'])->name('nutzer.rolle');
    Route::patch('/nutzer/{user}/aktiv', [NutzerController::class, 'aktiv'])->name('nutzer.aktiv');
    Route::post('/nutzer/{user}/zuruecksetzen', [NutzerController::class, 'zuruecksetzen'])->name('nutzer.zuruecksetzen');

    Route::get('/start', [StartController::class, 'index'])->name('start');
    Route::get('/hilfe', [HilfeController::class, 'index'])->name('hilfe');
    Route::get('/feedback', [FeedbackController::class, 'formular'])->name('feedback.formular');
    Route::post('/feedback', [FeedbackController::class, 'speichern'])->name('feedback.speichern');
    Route::get('/feedback/alle', [FeedbackController::class, 'alle'])->name('feedback.alle');
    Route::post('/feedback/{feedback}/entscheiden', [FeedbackController::class, 'entscheiden'])->name('feedback.entscheiden');
    Route::post('/feedback/{feedback}/unbedenklich', [FeedbackController::class, 'unbedenklich'])->name('feedback.unbedenklich');
    Route::get('/projekte', [ProjektController::class, 'index'])->name('projekte.index');
    Route::get('/projekte/neu', [ProjektController::class, 'neu'])->name('projekte.neu');
    Route::post('/projekte', [ProjektController::class, 'speichern'])->name('projekte.speichern');
    Route::get('/projekte/{projekt}', [ProjektController::class, 'show'])->name('projekte.show');
    Route::patch('/projekte/{projekt}/leitung', [ProjektController::class, 'leitung'])->name('projekte.leitung');
    Route::patch('/projekte/{projekt}/termin', [ProjektController::class, 'termin'])->name('projekte.termin');
    Route::patch('/projekte/{projekt}/details', [ProjektController::class, 'details'])->name('projekte.details');
    Route::post('/projekte/{projekt}/bereiche', [ProjektController::class, 'bereichAnlegen'])->name('bereiche.anlegen');
    Route::patch('/bereiche/{bereich}/verantwortlich', [ProjektController::class, 'verantwortlich'])->name('bereiche.verantwortlich');
    Route::post('/bereiche/{bereich}/aufgaben', [ProjektController::class, 'aufgabeAnlegen'])->name('aufgaben.anlegen');
    Route::put('/aufgaben/{aufgabe}', [ProjektController::class, 'aufgabeAendern'])->name('aufgaben.aendern');
    Route::delete('/aufgaben/{aufgabe}', [ProjektController::class, 'aufgabeLoeschen'])->name('aufgaben.loeschen');
    Route::put('/vorlage/bereiche/{bereich}', [VorlageController::class, 'bereichAendern'])->name('vorlage.bereich.aendern');
    Route::delete('/vorlage/bereiche/{bereich}', [VorlageController::class, 'bereichLoeschen'])->name('vorlage.bereich.loeschen');
    Route::put('/vorlage/aufgaben/{aufgabe}', [VorlageController::class, 'aufgabeAendern'])->name('vorlage.aufgabe.aendern');
    Route::delete('/vorlage/aufgaben/{aufgabe}', [VorlageController::class, 'aufgabeLoeschen'])->name('vorlage.aufgabe.loeschen');
    Route::patch('/aufgaben/{aufgabe}/erledigt', [ProjektController::class, 'erledigt'])->name('aufgaben.erledigt');

    Route::post('/reihen', [VorlageController::class, 'reiheAnlegen'])->name('reihen.anlegen');
    Route::get('/reihen/{reihe}/vorlage', [VorlageController::class, 'show'])->name('vorlage.show');
    Route::post('/reihen/{reihe}/vorlage/bereiche', [VorlageController::class, 'bereichAnlegen'])->name('vorlage.bereich');
    Route::post('/vorlage/bereiche/{bereich}/aufgaben', [VorlageController::class, 'aufgabeAnlegen'])->name('vorlage.aufgabe');
});

<?php

namespace App\Providers;

use App\Enums\Funktion;
use App\Models\Projekt;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Erzeugte Links (auch in Mails) kommen aus APP_URL, nicht aus dem Host-Kopf der Anfrage (Schutz vor Host-Header-Einschleusung).
        $url = (string) config('app.url');
        if ($url !== '' && ! str_contains($url, 'localhost') && ! $this->app->runningUnitTests()) {
            \Illuminate\Support\Facades\URL::forceRootUrl($url);
        }
        \Illuminate\Support\Facades\View::composer('*', fn ($v) => $v->with('kompakt', auth()->check() && auth()->user()->kompakt()));
        \Illuminate\Support\Carbon::macro('lokal', function () {
            /** @var \Carbon\CarbonInterface $this */
            return $this->copy()->setTimezone(config('app.anzeige_zeitzone'));
        });
        // Mehrere Vorstandsmitglieder im gleichen WLAN dürfen sich anmelden: begrenzt wird je E-Mail und Adresse, zusätzlich großzügig je Adresse.
        RateLimiter::for('anmelden', fn (Request $r) => [Limit::perMinute(6)->by(mb_strtolower((string) $r->input('email')).'|'.$r->ip()), Limit::perMinute(60)->by($r->ip())]);
        RateLimiter::for('code', fn (Request $r) => [Limit::perMinute(6)->by('code|'.($r->session()->get('zf_offen') ?? $r->ip())), Limit::perMinute(60)->by($r->ip())]);
        foreach (Funktion::cases() as $funktion) {
            Gate::define($funktion->value, fn (User $user) => $user->darf($funktion));
        }
        // Rechte, die entweder allgemein gelten oder über die Projektleitung für genau ein Projekt.
        foreach (['projekt-pflegen' => Funktion::ProjekteVerwalten, 'projekt-nachweise-senden' => Funktion::NachweiseSenden, 'projekt-vor-ort' => Funktion::VorOrtUnterschreiben] as $name => $funktion) {
            // Abgeschlossene Projekte werden nicht mehr gepflegt
            Gate::define($name, fn (User $user, Projekt $projekt) => ($user->darf($funktion) || $user->leitet($projekt->id))
                && ($name !== 'projekt-pflegen' || ! $projekt->abgeschlossen()));
        }
        // Links und Anhänge dürfen auch nach dem Abschluss ergänzt werden (Fotos kommen oft erst danach)
        Gate::define('projekt-anhaenge', fn (User $user, Projekt $projekt) => $user->darf(Funktion::ProjekteVerwalten) || $user->leitet($projekt->id));
        Gate::define('belege-sehen', fn (User $user) => $user->darf(Funktion::BelegeErfassen) || $user->darf(Funktion::BelegeErstatten) || $user->geleiteteProjektIds() !== []);
        Gate::define('belege-neu', fn (User $user) => $user->darf(Funktion::BelegeErfassen) || $user->geleiteteProjektIds() !== []);
    }
}

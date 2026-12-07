<?php

namespace App\Http\Controllers;

use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

class ZweiFaktorController extends Controller
{
    private const GUELTIG_SEKUNDEN = 300;

    /** Zweiter Schritt der Anmeldung für Nutzer mit eingerichtetem Zwei-Faktor. */
    public function codeFormular(Request $request): \Illuminate\Contracts\View\View|RedirectResponse
    {
        if (! $this->offenerNutzer($request)) {
            return redirect()->route('login');
        }

        return view('zwei-faktor.code');
    }

    public function codePruefen(Request $request): RedirectResponse
    {
        $user = $this->offenerNutzer($request);
        if (! $user) {
            return redirect()->route('login');
        }
        $eingabe = trim((string) $request->input('code'));
        if ($this->akzeptiert($user, $eingabe)) {
            $request->session()->forget(['zf_offen', 'zf_zeit']);
            Auth::login($user);
            $request->session()->regenerate();

            return redirect()->intended(route('start'));
        }

        return back()->withErrors(['code' => 'Der Code stimmt nicht.']);
    }

    public function einrichtenFormular(Request $request)
    {
        $user = $request->user();
        if ($user->totp_bestaetigt_am !== null) {
            return redirect()->route('projekte.index');
        }
        $google = new Google2FA();
        if (! $user->totp_secret) {
            $user->forceFill(['totp_secret' => $google->generateSecretKey(32)])->save();
        }
        $url = $google->getQRCodeUrl(config('app.name'), $user->email, $user->totp_secret);
        $qr = (new Writer(new ImageRenderer(new RendererStyle(220, 2), new SvgImageBackEnd())))->writeString($url);

        return view('zwei-faktor.einrichten', ['qr' => $qr, 'geheimnis' => $user->totp_secret]);
    }

    public function einrichtenBestaetigen(Request $request)
    {
        $user = $request->user();
        $schritt = (new Google2FA())->verifyKeyNewer((string) $user->totp_secret, trim((string) $request->input('code')), 0);
        if ($user->totp_bestaetigt_am !== null || $schritt === false) {
            return back()->withErrors(['code' => 'Der Code stimmt nicht.']);
        }
        $klar = collect(range(1, 8))->map(fn () => Str::lower(Str::random(5).'-'.Str::random(5)))->all();
        $user->forceFill([
            'totp_bestaetigt_am' => now(),
            'totp_letzter_schritt' => $schritt,
            'totp_wiederherstellung' => array_map(fn ($c) => Hash::make($c), $klar),
        ])->save();

        return view('zwei-faktor.codes', ['codes' => $klar]);
    }

    private function offenerNutzer(Request $request): ?User
    {
        $id = $request->session()->get('zf_offen');
        if (! $id || now()->timestamp - (int) $request->session()->get('zf_zeit', 0) > self::GUELTIG_SEKUNDEN) {
            return null;
        }

        return User::find($id);
    }

    private function akzeptiert(User $user, string $eingabe): bool
    {
        if (preg_match('/^\d{6}$/', $eingabe)) {
            $schritt = (new Google2FA())->verifyKeyNewer((string) $user->totp_secret, $eingabe, (int) $user->totp_letzter_schritt);
            if ($schritt === false) {
                return false;
            }
            $user->forceFill(['totp_letzter_schritt' => $schritt])->save();

            return true;
        }
        $codes = $user->totp_wiederherstellung ?? [];
        foreach ($codes as $i => $hash) {
            if (Hash::check(Str::lower($eingabe), $hash)) {
                unset($codes[$i]);
                $user->forceFill(['totp_wiederherstellung' => array_values($codes)])->save();

                return true;
            }
        }

        return false;
    }
}

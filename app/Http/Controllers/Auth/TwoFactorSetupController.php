<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use PragmaRX\Google2FA\Google2FA;

class TwoFactorSetupController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();

        if ($user->hasTwoFactorEnabled()) {
            return view('auth.two-factor-setup', [
                'enabled' => true,
                'recoveryCodes' => $user->two_factor_recovery_codes ?? [],
            ]);
        }

        if (! $user->two_factor_secret) {
            $user->two_factor_secret = (new Google2FA)->generateSecretKey();
            $user->save();
        }

        $otpauth = (new Google2FA)->getQRCodeUrl(config('app.name'), $user->email, $user->two_factor_secret);

        $renderer = new ImageRenderer(new RendererStyle(220, 1), new SvgImageBackEnd);
        $qrSvg = (new Writer($renderer))->writeString($otpauth);

        return view('auth.two-factor-setup', [
            'enabled' => false,
            'secret' => $user->two_factor_secret,
            'qrSvg' => $qrSvg,
        ]);
    }

    public function confirm(Request $request): RedirectResponse
    {
        $request->validate([
            'code' => ['required', 'string'],
        ]);

        $user = $request->user();

        if ($user->hasTwoFactorEnabled()) {
            return redirect()->route('profile.edit');
        }

        if (! $user->two_factor_secret) {
            return redirect()->route('two-factor.setup');
        }

        $code = preg_replace('/\s+/', '', $request->string('code')->toString()) ?? '';

        if (! (new Google2FA)->verifyKey($user->two_factor_secret, $code)) {
            throw ValidationException::withMessages([
                'code' => 'El código no es válido. Revisa tu aplicación autenticadora.',
            ]);
        }

        $codes = collect(range(1, 8))
            ->map(fn () => Str::upper(Str::random(4).'-'.Str::random(4)))
            ->all();

        $user->two_factor_confirmed_at = now();
        $user->two_factor_recovery_codes = $codes;
        $user->save();

        return redirect()->route('two-factor.setup')
            ->with('status', '2fa-enabled')
            ->with('status_icon', 'shield')
            ->with('status_tone', 'success');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();
        $user->two_factor_secret = null;
        $user->two_factor_recovery_codes = null;
        $user->two_factor_confirmed_at = null;
        $user->save();

        return redirect()->route('profile.edit')
            ->with('status', '2fa-disabled')
            ->with('status_icon', 'shield')
            ->with('status_tone', 'warning');
    }

    public function regenerateRecoveryCodes(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user->hasTwoFactorEnabled()) {
            return redirect()->route('profile.edit');
        }

        $codes = collect(range(1, 8))
            ->map(fn () => Str::upper(Str::random(4).'-'.Str::random(4)))
            ->all();

        $user->two_factor_recovery_codes = $codes;
        $user->save();

        return redirect()->route('two-factor.setup')
            ->with('status', 'recovery-regenerated')
            ->with('status_icon', 'shield')
            ->with('status_tone', 'warning');
    }
}

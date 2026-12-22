<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use PragmaRX\Google2FA\Google2FA;

class TwoFactorChallengeController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has('login.id')) {
            return redirect()->route('login');
        }

        return view('auth.two-factor-challenge');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'code' => ['required', 'string'],
        ]);

        $id = $request->session()->get('login.id');
        $user = $id ? User::query()->find($id) : null;

        if ($user === null || $user->isBlocked() || ! $user->hasTwoFactorEnabled()) {
            $request->session()->forget(['login.id', 'login.remember']);

            return redirect()->route('login');
        }

        $code = preg_replace('/\s+/', '', $request->string('code')->toString()) ?? '';
        $valid = false;

        if ($user->two_factor_secret) {
            $valid = (new Google2FA)->verifyKey($user->two_factor_secret, $code);
        }

        if (! $valid) {
            $recovery = collect($user->two_factor_recovery_codes ?? []);
            $match = $recovery->first(fn (string $item) => hash_equals(strtoupper($item), strtoupper($code)));

            if ($match !== null) {
                $valid = true;
                $user->two_factor_recovery_codes = $recovery->reject(fn (string $item) => $item === $match)->values()->all();
                $user->save();
            }
        }

        if (! $valid) {
            throw ValidationException::withMessages([
                'code' => 'El código de verificación no es válido.',
            ]);
        }

        Auth::login($user, (bool) $request->session()->pull('login.remember', false));
        $request->session()->forget(['login.id', 'login.remember']);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }
}

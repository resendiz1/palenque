<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register', [
            'minAge' => (int) config('derbys.min_age', 18),
            'maxBirthdate' => now()->subYears((int) config('derbys.min_age', 18))->format('Y-m-d'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $maxBirthdate = now()->subYears((int) config('derbys.min_age', 18))->format('Y-m-d');

        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'birthdate' => ['required', 'date', 'before_or_equal:'.$maxBirthdate],
            'password' => ['required', 'confirmed', Password::defaults()],
            'terms' => ['accepted'],
        ], [
            'birthdate.before_or_equal' => 'Debes tener al menos '.config('derbys.min_age', 18).' años para registrarte.',
            'terms.accepted' => 'Debes aceptar los términos y el aviso de juego responsable.',
        ]);

        $user = DB::transaction(function () use ($data) {
            $user = User::query()->create([
                'name' => trim($data['first_name'].' '.$data['last_name']),
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'birthdate' => $data['birthdate'],
                'password' => $data['password'],
            ]);

            $user->wallet()->create([
                'available_balance' => 0,
                'held_balance' => 0,
            ]);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }
}

<?php

namespace App\Http\Controllers;

use App\Services\MovementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function __construct(private readonly MovementService $movements) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $wallet = $user->wallet()->firstOrCreate(['user_id' => $user->id]);

        $movements = $user->movements()
            ->latest()
            ->paginate(15);

        return view('account.index', [
            'wallet' => $wallet,
            'movements' => $movements,
            'monthMovements' => $user->movements()
                ->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])
                ->count(),
        ]);
    }

    public function deposit(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:1'],
            'method' => ['required', 'in:tarjeta,spei,oxxo'],
            'holder' => ['nullable', 'string', 'max:120'],
            'card_last4' => ['nullable', 'string', 'max:4'],
            'clabe' => ['nullable', 'string', 'max:18'],
            'bank' => ['nullable', 'string', 'max:80'],
            'email' => ['nullable', 'email', 'max:150'],
        ]);

        $this->movements->requestDeposit(
            $request->user(),
            (float) $data['amount'],
            strtoupper($data['method']),
            array_filter([
                'holder' => $data['holder'] ?? null,
                'card_last4' => $data['card_last4'] ?? null,
                'clabe_last4' => isset($data['clabe']) ? substr($data['clabe'], -4) : null,
                'bank' => $data['bank'] ?? null,
                'email' => $data['email'] ?? null,
            ], fn ($value) => $value !== null),
        );

        return redirect()->route('account.index')
            ->with('status', 'Solicitud de ingreso registrada. Queda pendiente de aprobación administrativa.');
    }

    public function withdraw(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:1'],
            'method' => ['required', 'in:banco,tarjeta'],
            'clabe' => ['nullable', 'string', 'max:18'],
            'bank' => ['nullable', 'string', 'max:80'],
            'holder' => ['nullable', 'string', 'max:120'],
            'card_last4' => ['nullable', 'string', 'max:4'],
        ]);

        $this->movements->requestWithdrawal(
            $request->user(),
            (float) $data['amount'],
            strtoupper($data['method']),
            array_filter([
                'clabe_last4' => isset($data['clabe']) ? substr($data['clabe'], -4) : null,
                'bank' => $data['bank'] ?? null,
                'holder' => $data['holder'] ?? null,
                'card_last4' => $data['card_last4'] ?? null,
            ], fn ($value) => $value !== null),
        );

        return redirect()->route('account.index')
            ->with('status', 'Solicitud de retiro registrada. El importe quedó retenido hasta su aprobación.');
    }
}

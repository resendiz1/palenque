<?php

namespace App\Http\Controllers;

use App\Enums\MovementStatus;
use App\Enums\MovementType;
use App\Http\Requests\StoreDepositRequest;
use App\Http\Requests\StoreReceiptRequest;
use App\Models\Movement;
use App\Models\Setting;
use App\Rules\ValidClabe;
use App\Services\MovementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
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

        $pendingOxxo = $user->movements()
            ->where('type', MovementType::Deposito)
            ->where('status', MovementStatus::Pendiente)
            ->whereRaw('UPPER(method) = ?', ['OXXO'])
            ->latest()
            ->get();

        return view('account.index', [
            'wallet' => $wallet,
            'movements' => $movements,
            'pendingOxxo' => $pendingOxxo,
            'oxxo' => $this->oxxoSettings(),
            'monthMovements' => $user->movements()
                ->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])
                ->count(),
        ]);
    }

    public function deposit(StoreDepositRequest $request): RedirectResponse
    {
        $data = $request->validated();

        if ($data['method'] === 'oxxo') {
            $oxxo = $this->oxxoSettings();

            if (! $this->oxxoIsReady($oxxo)) {
                throw ValidationException::withMessages([
                    'method' => 'El depósito OXXO todavía no está configurado. Intenta con tarjeta.',
                ]);
            }

            $this->movements->requestDeposit($request->user(), (float) $data['amount'], 'OXXO', [
                'oxxo' => [
                    'clabe' => $oxxo['clabe'],
                    'holder' => $oxxo['holder'],
                    'bank' => $oxxo['bank'],
                    'ticket_path' => null,
                ],
            ]);

            return redirect()->route('account.index')
                ->with('status', 'Solicitud OXXO generada. Realiza el pago y sube tu comprobante para completar el depósito.');
        }

        $digits = preg_replace('/\D/', '', $data['card_number']) ?? '';

        $this->movements->requestDeposit($request->user(), (float) $data['amount'], 'TARJETA', [
            'holder' => $data['holder'],
            'card_last4' => substr($digits, -4),
            'card_expiry' => $data['card_expiry'],
        ]);

        return redirect()->route('account.index')
            ->with('status', 'Solicitud de ingreso con tarjeta registrada. Queda pendiente de aprobación administrativa.');
    }

    public function uploadReceipt(StoreReceiptRequest $request, Movement $movement): RedirectResponse
    {
        abort_unless($movement->user_id === $request->user()->id, 403);
        abort_unless($movement->requiresOxxoReceipt(), 404);

        if ($movement->status !== MovementStatus::Pendiente) {
            throw ValidationException::withMessages([
                'ticket' => 'Este depósito ya no admite comprobante.',
            ]);
        }

        $this->movements->attachDepositReceipt($movement, $request->file('ticket'));

        return redirect()->route('account.index')
            ->with('status', 'Comprobante OXXO recibido. Tu depósito quedará en revisión administrativa.');
    }

    public function withdraw(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:1'],
            'method' => ['required', 'in:banco,tarjeta'],
            'clabe' => ['nullable', 'required_if:method,banco', 'string', new ValidClabe],
            'bank' => ['nullable', 'string', 'max:80'],
            'holder' => ['nullable', 'string', 'max:120'],
            'card_last4' => ['nullable', 'required_if:method,tarjeta', 'digits:4'],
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

    /**
     * @return array{clabe: ?string, holder: ?string, bank: ?string}
     */
    private function oxxoSettings(): array
    {
        return [
            'clabe' => Setting::get('oxxo_clabe'),
            'holder' => Setting::get('oxxo_holder'),
            'bank' => Setting::get('oxxo_bank'),
        ];
    }

    /**
     * @param  array{clabe: ?string, holder: ?string, bank: ?string}  $oxxo
     */
    private function oxxoIsReady(array $oxxo): bool
    {
        return filled($oxxo['clabe']) && filled($oxxo['holder']) && filled($oxxo['bank']);
    }
}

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
use App\Services\OxxoQrCode;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response as PdfResponse;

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

    public function deposit(StoreDepositRequest $request): RedirectResponse|JsonResponse
    {
        $data = $request->validated();
        $oxxo = $this->oxxoSettings();

        if (! $this->oxxoIsReady($oxxo)) {
            throw ValidationException::withMessages([
                'method' => 'El depósito todavía no está configurado.',
            ]);
        }

        $movement = $this->movements->requestDeposit($request->user(), (float) $data['amount'], 'OXXO', [
            'oxxo' => [
                'clabe' => $oxxo['clabe'],
                'holder' => $oxxo['holder'],
                'bank' => $oxxo['bank'],
                'ticket_path' => null,
            ],
        ]);

        $ticketUrl = route('account.deposit.ticket', $movement);

        if ($request->expectsJson()) {
            session()->flash('status', 'Depósito registrado. Queda pendiente de aprobación administrativa.');

            return response()->json([
                'open' => $ticketUrl,
                'reload' => true,
            ]);
        }

        return redirect()->to($ticketUrl);
    }

    public function depositTicket(Request $request, Movement $movement): PdfResponse
    {
        abort_unless($movement->user_id === $request->user()->id, 403);
        abort_unless($movement->requiresOxxoReceipt(), 404);

        $oxxo = $movement->metadata['oxxo'] ?? [];
        $settings = $this->oxxoSettings();
        $reference = str_pad((string) $movement->id, 8, '0', STR_PAD_LEFT);
        $amount = (float) $movement->amount;
        $clabe = $oxxo['clabe'] ?? $settings['clabe'];

        $qrPayload = implode('|', [(string) $clabe, $reference, number_format($amount, 2, '.', '')]);

        $pdf = Pdf::loadView('pdf.oxxo-ticket', [
            'movement' => $movement,
            'clabe' => $clabe,
            'holder' => $oxxo['holder'] ?? $settings['holder'],
            'bank' => $oxxo['bank'] ?? $settings['bank'],
            'reference' => $reference,
            'amount' => $amount,
            'qr' => OxxoQrCode::dataUri($qrPayload),
            'issuedAt' => $movement->created_at,
        ])->setPaper('letter');

        return $pdf->stream('ficha-deposito-'.$reference.'.pdf');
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
            ->with('status', 'Comprobante recibido. Tu depósito quedará en revisión administrativa.')
            ->with('status_icon', 'money')
            ->with('status_tone', 'warning');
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
            ->with('status', 'Solicitud de retiro registrada. El importe quedó retenido hasta su aprobación.')
            ->with('status_icon', 'money')
            ->with('status_tone', 'warning');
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

<?php

namespace App\Http\Controllers;

use App\Enums\BetModality;
use App\Enums\BetSide;
use App\Enums\BetStatus;
use App\Models\Bet;
use App\Models\Stream;
use App\Services\BetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BetController extends Controller
{
    public function __construct(private readonly BetService $bets) {}

    public function store(Request $request, Stream $stream): RedirectResponse
    {
        $data = $request->validate([
            'side' => ['required', Rule::enum(BetSide::class)],
            'modality' => ['nullable', Rule::enum(BetModality::class)],
            'percentage' => [
                'nullable',
                'integer',
                'min:'.BetModality::minPercentage(),
                'max:'.BetModality::maxPercentage(),
                'required_with:modality',
                Rule::prohibitedIf(fn (): bool => ! $request->filled('modality')),
            ],
            'amount' => ['required', 'decimal:0,2', 'gt:0'],
        ]);

        $modality = isset($data['modality']) && $data['modality'] !== '' ? BetModality::from($data['modality']) : null;
        $percentage = isset($data['percentage']) ? (int) $data['percentage'] : null;

        $bet = $this->bets->createOffer(
            $request->user(),
            $stream,
            BetSide::from($data['side']),
            (string) $data['amount'],
            $modality,
            $percentage,
        );

        $message = $bet->status === BetStatus::Emparejada
            ? 'Tu oferta se publicó y ya se emparejó con una contraparte.'
            : 'Tu oferta se publicó. Las fichas quedaron retenidas hasta encontrar contraparte.';

        return redirect()->route('streams.show', $stream)
            ->with('status', $message)
            ->with('status_icon', 'bet')
            ->with('status_tone', 'success');
    }

    public function cover(Request $request, Bet $bet): RedirectResponse
    {
        $this->bets->cover($request->user(), $bet);

        return redirect()->route('streams.show', $bet->stream_id)
            ->with('status', 'Cubriste la oferta por las mismas fichas. La participación quedó emparejada.')
            ->with('status_icon', 'bet')
            ->with('status_tone', 'success');
    }

    public function cancel(Request $request, Bet $bet): RedirectResponse
    {
        $streamId = $bet->stream_id;
        $this->bets->cancel($request->user(), $bet);

        return redirect()->route('streams.show', $streamId)
            ->with('status', 'Oferta cancelada. El saldo retenido se liberó.')
            ->with('status_icon', 'bet')
            ->with('status_tone', 'warning');
    }
}

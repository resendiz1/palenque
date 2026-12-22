<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StreamResult;
use App\Enums\StreamStatus;
use App\Http\Controllers\Controller;
use App\Models\StreamRound;
use App\Services\SettlementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ResultController extends Controller
{
    public function __construct(private readonly SettlementService $settlement) {}

    public function confirm(Request $request, StreamRound $round): View|RedirectResponse
    {
        $round->loadMissing('stream');

        if ($round->isFinished()) {
            return redirect()->route('admin.streams.index', ['stream' => $round->stream_id])
                ->withErrors(['result' => 'Esta jugada ya fue finalizada.']);
        }

        if ($round->stream->status !== StreamStatus::EnVivo || (! $round->acceptsOffers() && ! $round->isConfirmingWinner())) {
            return redirect()->route('admin.streams.index', ['stream' => $round->stream_id])
                ->withErrors(['result' => 'Esta jugada no puede confirmarse en su estado actual.']);
        }

        $data = $request->validate([
            'result' => ['required', Rule::enum(StreamResult::class)],
        ]);

        $result = StreamResult::from($data['result']);

        return view('admin.streams.confirm', [
            'round' => $round,
            'stream' => $round->stream,
            'result' => $result,
            'plan' => $this->settlement->preview($round, $result),
            'results' => StreamResult::cases(),
        ]);
    }

    public function store(Request $request, StreamRound $round): RedirectResponse
    {
        $data = $request->validate([
            'result' => ['required', Rule::enum(StreamResult::class)],
        ]);

        $this->settlement->confirm($round, StreamResult::from($data['result']));

        return redirect()->route('admin.streams.index', ['stream' => $round->stream_id])
            ->with('status', 'Ganador confirmado. Premios pagados y comisión acreditada a la plataforma. Puedes abrir una nueva jugada.')
            ->with('status_icon', 'stream')
            ->with('status_tone', 'success');
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StreamResult;
use App\Http\Controllers\Controller;
use App\Models\Stream;
use App\Services\SettlementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ResultController extends Controller
{
    public function __construct(private readonly SettlementService $settlement) {}

    public function confirm(Request $request, Stream $stream): View|RedirectResponse
    {
        if (! $stream->isConfirmingWinner()) {
            return redirect()->route('admin.streams.index', ['stream' => $stream->id])
                ->withErrors(['result' => 'Primero cierra las participaciones para confirmar el ganador.']);
        }

        $data = $request->validate([
            'result' => ['required', Rule::enum(StreamResult::class)],
        ]);

        $result = StreamResult::from($data['result']);

        return view('admin.streams.confirm', [
            'stream' => $stream,
            'result' => $result,
            'plan' => $this->settlement->preview($stream, $result),
            'results' => StreamResult::cases(),
        ]);
    }

    public function store(Request $request, Stream $stream): RedirectResponse
    {
        $data = $request->validate([
            'result' => ['required', Rule::enum(StreamResult::class)],
        ]);

        $this->settlement->confirm($stream, StreamResult::from($data['result']));

        return redirect()->route('admin.streams.index', ['stream' => $stream->id])
            ->with('status', 'Ganador confirmado. Los premios quedaron pendientes de aprobación.')
            ->with('status_icon', 'stream')
            ->with('status_tone', 'success');
    }
}

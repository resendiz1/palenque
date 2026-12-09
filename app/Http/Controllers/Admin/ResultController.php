<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StreamResult;
use App\Http\Controllers\Controller;
use App\Models\Stream;
use App\Services\SettlementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ResultController extends Controller
{
    public function __construct(private readonly SettlementService $settlement) {}

    public function store(Request $request, Stream $stream): RedirectResponse
    {
        $data = $request->validate([
            'result' => ['required', Rule::enum(StreamResult::class)],
        ]);

        $this->settlement->settle($stream, StreamResult::from($data['result']));

        return redirect()->route('admin.streams.index', ['stream' => $stream->id])
            ->with('status', 'Resultado registrado y apuestas liquidadas.');
    }
}

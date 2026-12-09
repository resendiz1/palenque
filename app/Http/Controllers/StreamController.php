<?php

namespace App\Http\Controllers;

use App\Enums\BetStatus;
use App\Enums\StreamStatus;
use App\Models\Admin;
use App\Models\Stream;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StreamController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->string('status')->toString() ?: 'todas';

        $streams = Stream::query()
            ->when($filter !== 'todas' && $filter !== '', function ($query) use ($filter) {
                $query->where('status', $filter);
            })
            ->orderByRaw("CASE status WHEN 'en_vivo' THEN 0 WHEN 'programada' THEN 1 ELSE 2 END")
            ->orderByDesc('start_at')
            ->get();

        $counts = [
            'todas' => Stream::query()->count(),
            'en_vivo' => Stream::query()->where('status', StreamStatus::EnVivo)->count(),
            'programada' => Stream::query()->where('status', StreamStatus::Programada)->count(),
            'finalizada' => Stream::query()->where('status', StreamStatus::Finalizada)->count(),
        ];

        return view('streams.index', [
            'streams' => $streams,
            'filter' => $filter,
            'counts' => $counts,
        ]);
    }

    public function show(Request $request, Stream $stream): View
    {
        $stream->load(['comments.user']);

        $offers = $stream->bets()
            ->with('user')
            ->where('status', BetStatus::Pendiente)
            ->oldest()
            ->get();

        $current = $request->user();
        $isAdmin = $current instanceof Admin;
        $user = null;
        $wallet = null;
        $myActiveBets = collect();

        if (! $isAdmin) {
            $user = $current;
            $wallet = $user->wallet()->firstOrCreate(['user_id' => $user->id]);

            $myActiveBets = $stream->bets()
                ->where('user_id', $user->id)
                ->whereIn('status', [BetStatus::Pendiente, BetStatus::Emparejada])
                ->latest()
                ->get();
        }

        return view('streams.show', [
            'stream' => $stream,
            'offers' => $offers,
            'wallet' => $wallet,
            'myActiveBets' => $myActiveBets,
            'isAdmin' => $isAdmin,
            'denominations' => config('derbys.denominations'),
        ]);
    }
}

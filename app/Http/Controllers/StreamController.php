<?php

namespace App\Http\Controllers;

use App\Enums\BetModality;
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
            ->with(['activeRound', 'currentRound'])
            ->when($filter === 'en_vivo', function ($query) {
                $query->where('status', StreamStatus::EnVivo);
            })
            ->when($filter !== 'todas' && $filter !== '' && $filter !== 'en_vivo', function ($query) use ($filter) {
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
        $stream->load(['comments.user', 'rounds' => fn ($query) => $query->orderByDesc('number')]);
        $activeRound = $stream->activeRoundModel();
        $currentRound = $activeRound ?? $stream->rounds->first();

        $offers = collect();
        $myActiveBets = collect();

        if ($activeRound) {
            $offers = $activeRound->bets()
                ->with('user')
                ->where('status', BetStatus::Pendiente)
                ->oldest()
                ->get();
        }

        $current = $request->user();
        $isAdmin = $current instanceof Admin;
        $user = null;
        $wallet = null;

        if (! $isAdmin) {
            $user = $current;
            $wallet = $user->wallet()->firstOrCreate(['user_id' => $user->id]);

            if ($activeRound) {
                $myActiveBets = $activeRound->bets()
                    ->where('user_id', $user->id)
                    ->whereIn('status', [BetStatus::Pendiente, BetStatus::Emparejada])
                    ->latest()
                    ->get();
            }
        }

        $defaultPercentage = 80;

        return view('streams.show', [
            'stream' => $stream,
            'activeRound' => $activeRound,
            'currentRound' => $currentRound,
            'rounds' => $stream->rounds,
            'offers' => $offers,
            'wallet' => $wallet,
            'myActiveBets' => $myActiveBets,
            'isAdmin' => $isAdmin,
            'denominations' => config('derbys.denominations'),
            'percentages' => range(BetModality::minPercentage(), BetModality::maxPercentage(), 10),
            'defaultPercentage' => $defaultPercentage,
        ]);
    }
}

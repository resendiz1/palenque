<?php

namespace App\Http\Controllers;

use App\Enums\BetStatus;
use App\Enums\MovementType;
use App\Enums\StreamStatus;
use App\Models\Movement;
use App\Models\Stream;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $wallet = $user->wallet()->firstOrCreate(['user_id' => $user->id]);

        $activeMatchings = $user->bets()->where('status', BetStatus::Emparejada)->count();

        $monthActivity = (float) $user->movements()
            ->whereIn('type', [MovementType::Apuesta, MovementType::Premio])
            ->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->sum('amount');

        $streams = Stream::query()
            ->with(['activeRound', 'currentRound'])
            ->whereIn('status', [StreamStatus::EnVivo, StreamStatus::Programada])
            ->orderByRaw("CASE status WHEN 'en_vivo' THEN 0 WHEN 'programada' THEN 1 ELSE 2 END")
            ->orderBy('start_at')
            ->limit(3)
            ->get();

        $activeBets = $user->bets()
            ->with(['stream', 'round'])
            ->whereIn('status', [BetStatus::Emparejada, BetStatus::Pendiente])
            ->latest()
            ->limit(3)
            ->get();

        $recentActivity = Movement::query()
            ->where('user_id', $user->id)
            ->latest()
            ->limit(4)
            ->get();

        return view('dashboard', [
            'wallet' => $wallet,
            'activeMatchings' => $activeMatchings,
            'monthActivity' => $monthActivity,
            'streams' => $streams,
            'activeBets' => $activeBets,
            'recentActivity' => $recentActivity,
            'denominations' => config('derbys.denominations'),
        ]);
    }
}

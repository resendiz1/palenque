<?php

namespace App\Http\Controllers;

use App\Enums\BetStatus;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MyBetController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $wallet = $user->wallet()->firstOrCreate(['user_id' => $user->id]);

        $bets = $user->bets()
            ->with(['stream', 'round'])
            ->orderByRaw("CASE status WHEN 'pendiente' THEN 0 WHEN 'emparejada' THEN 1 WHEN 'ganada' THEN 2 WHEN 'perdida' THEN 3 WHEN 'reembolsada' THEN 4 ELSE 5 END")
            ->latest()
            ->get();

        $metrics = [
            'matched' => $user->bets()->where('status', BetStatus::Emparejada)->count(),
            'pending' => $user->bets()->where('status', BetStatus::Pendiente)->count(),
            'resolved' => $user->bets()
                ->whereIn('status', [BetStatus::Ganada, BetStatus::Perdida, BetStatus::Reembolsada])
                ->where('updated_at', '>=', now()->subDays(30))
                ->count(),
        ];

        return view('bets.index', [
            'bets' => $bets,
            'wallet' => $wallet,
            'metrics' => $metrics,
        ]);
    }
}

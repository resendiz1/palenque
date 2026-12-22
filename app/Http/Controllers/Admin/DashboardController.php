<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MovementStatus;
use App\Enums\StreamStatus;
use App\Http\Controllers\Controller;
use App\Models\Movement;
use App\Models\Stream;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $pending = Movement::query()->where('status', MovementStatus::Pendiente);

        $kpis = [
            'pending_count' => (clone $pending)->count(),
            'pending_amount' => (float) (clone $pending)->sum('amount'),
            'live_count' => Stream::query()->where('status', StreamStatus::EnVivo)->whereNotNull('embed_src')->count(),
            'retained' => (float) Wallet::query()->sum('held_balance'),
            'participants' => User::query()->count(),
        ];

        $pendingMovements = Movement::query()
            ->with('user')
            ->where('status', MovementStatus::Pendiente)
            ->latest()
            ->limit(8)
            ->get();

        $streams = Stream::query()
            ->with('activeRound')
            ->whereIn('status', [StreamStatus::EnVivo, StreamStatus::Programada])
            ->orderByRaw("CASE status WHEN 'en_vivo' THEN 0 WHEN 'programada' THEN 1 ELSE 2 END")
            ->orderBy('start_at')
            ->limit(5)
            ->get();

        return view('admin.dashboard', [
            'kpis' => $kpis,
            'pendingMovements' => $pendingMovements,
            'streams' => $streams,
        ]);
    }
}

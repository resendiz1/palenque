<?php

namespace App\Http\Controllers;

use App\Enums\MovementType;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HistoryController extends Controller
{
    public function __invoke(Request $request): View
    {
        $filter = $request->string('type')->toString() ?: 'todos';
        $user = $request->user();

        $types = match ($filter) {
            'apuestas' => [MovementType::Apuesta],
            'premios' => [MovementType::Premio],
            'saldos' => [MovementType::Deposito, MovementType::Retiro, MovementType::Ajuste, MovementType::Reembolso],
            default => [],
        };

        $movements = $user->movements()
            ->with(['bet.stream'])
            ->when($types !== [], fn ($query) => $query->whereIn('type', $types))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $counts = [
            'todos' => $user->movements()->count(),
            'apuestas' => $user->movements()->where('type', MovementType::Apuesta)->count(),
            'premios' => $user->movements()->where('type', MovementType::Premio)->count(),
            'saldos' => $user->movements()->whereIn('type', [MovementType::Deposito, MovementType::Retiro, MovementType::Ajuste, MovementType::Reembolso])->count(),
        ];

        return view('history.index', [
            'movements' => $movements,
            'filter' => $filter,
            'counts' => $counts,
        ]);
    }
}

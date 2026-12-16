<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MovementStatus;
use App\Enums\MovementType;
use App\Http\Controllers\Controller;
use App\Models\Movement;
use App\Services\MovementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MovementController extends Controller
{
    public function __construct(private readonly MovementService $movements) {}

    public function index(Request $request): View
    {
        $filters = [
            'query' => $request->string('q')->toString(),
            'type' => $request->string('type')->toString() ?: 'todos',
            'status' => $request->string('status')->toString() ?: 'pendiente',
        ];

        $movements = Movement::query()
            ->with('user')
            ->when($filters['type'] !== 'todos', fn ($query) => $query->where('type', $filters['type']))
            ->when($filters['status'] !== 'todos', fn ($query) => $query->where('status', $filters['status']))
            ->when($filters['query'] !== '', function ($query) use ($filters) {
                $term = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $filters['query']).'%';
                $query->where(function ($inner) use ($term) {
                    $inner->where('reference', 'like', $term)
                        ->orWhere('method', 'like', $term)
                        ->orWhere('id', 'like', $term)
                        ->orWhereHas('user', function ($user) use ($term) {
                            $user->where('name', 'like', $term)->orWhere('email', 'like', $term);
                        });
                });
            })
            ->latest()
            ->paginate(25)
            ->withQueryString();

        $pending = Movement::query()->where('status', MovementStatus::Pendiente);

        return view('admin.movements.index', [
            'movements' => $movements,
            'filters' => $filters,
            'pendingCount' => (clone $pending)->count(),
            'pendingAmount' => (float) (clone $pending)->sum('amount'),
            'typeOptions' => [MovementType::Deposito, MovementType::Retiro, MovementType::Premio],
            'statusOptions' => MovementStatus::cases(),
        ]);
    }

    public function approve(Request $request, Movement $movement): RedirectResponse
    {
        $this->movements->approve($movement, $request->user('admin'));

        return back()
            ->with('status', 'Movimiento aprobado y saldo actualizado.')
            ->with('status_icon', 'money')
            ->with('status_tone', 'success');
    }

    public function reject(Request $request, Movement $movement): RedirectResponse
    {
        $this->movements->reject($movement, $request->user('admin'));

        return back()
            ->with('status', 'Movimiento rechazado.')
            ->with('status_icon', 'money')
            ->with('status_tone', 'danger');
    }

    public function receipt(Movement $movement): StreamedResponse
    {
        abort_unless($movement->hasOxxoTicket(), 404);

        return Storage::disk('local')->response((string) $movement->oxxoTicketPath());
    }
}

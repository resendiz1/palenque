<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\MovementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(private readonly MovementService $movements) {}

    public function index(Request $request): View
    {
        $filters = [
            'query' => $request->string('q')->toString(),
            'verification' => $request->string('verification')->toString() ?: 'todos',
        ];

        $users = User::query()
            ->with('wallet')
            ->withCount(['bets', 'movements'])
            ->when($filters['verification'] === 'pendiente', fn ($query) => $query->whereNull('identity_verified_at'))
            ->when($filters['verification'] === 'verificado', fn ($query) => $query->whereNotNull('identity_verified_at'))
            ->when($filters['query'] !== '', function ($query) use ($filters) {
                $term = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $filters['query']).'%';
                $query->where(function ($inner) use ($term) {
                    $inner->where('name', 'like', $term)
                        ->orWhere('email', 'like', $term)
                        ->orWhere('phone', 'like', $term);
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'filters' => $filters,
        ]);
    }

    public function show(User $user): View
    {
        $wallet = $user->wallet;

        $movements = $user->movements()
            ->latest()
            ->paginate(10, ['*'], 'movements_page')
            ->withQueryString();

        $bets = $user->bets()
            ->with('stream')
            ->latest()
            ->paginate(10, ['*'], 'bets_page')
            ->withQueryString();

        return view('admin.users.show', [
            'user' => $user,
            'wallet' => $wallet,
            'movements' => $movements,
            'bets' => $bets,
        ]);
    }

    public function verify(User $user, string $field): RedirectResponse
    {
        $column = match ($field) {
            'email' => 'email_verified_at',
            'phone' => 'phone_verified_at',
            'identity' => 'identity_verified_at',
            default => abort(404),
        };

        $user->forceFill([$column => now()])->save();

        $label = match ($field) {
            'email' => 'correo electrónico',
            'phone' => 'teléfono',
            'identity' => 'identidad',
        };

        return back()->with('status', 'Verificación de '.$label.' registrada.');
    }

    public function adjust(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'not_in:0'],
            'concept' => ['required', 'string', 'max:120'],
        ]);

        $this->movements->adjust($user, (float) $data['amount'], $data['concept'], $request->user('admin'));

        return back()->with('status', 'Ajuste de saldo registrado.');
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BetStatus;
use App\Enums\MovementType;
use App\Enums\StreamStatus;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\MovementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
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
            ->with(['wallet', 'streams'])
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

        $stats = [
            'total_users' => User::query()->count(),
            'participating_users' => User::query()
                ->whereHas('bets', fn ($query) => $query
                    ->whereIn('status', [BetStatus::Pendiente, BetStatus::Emparejada])
                    ->whereHas('stream', fn ($stream) => $stream
                        ->where('status', StreamStatus::EnVivo)))
                ->count(),
        ];

        return view('admin.users.index', [
            'users' => $users,
            'filters' => $filters,
            'stats' => $stats,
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

    public function bets(User $user): View
    {
        $bets = $user->bets()
            ->with('stream')
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.partials.bets', [
            'user' => $user,
            'bets' => $bets,
        ]);
    }

    public function money(User $user): View
    {
        $types = [
            MovementType::Deposito,
            MovementType::Retiro,
            MovementType::Ajuste,
            MovementType::Reembolso,
        ];

        $movements = $user->movements()
            ->whereIn('type', $types)
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.partials.money', [
            'user' => $user,
            'movements' => $movements,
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

        return back()
            ->with('status', 'Verificación de '.$label.' registrada.')
            ->with('status_icon', 'user')
            ->with('status_tone', 'success');
    }

    public function block(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:255'],
        ]);

        $user->forceFill([
            'blocked_at' => now(),
            'blocked_reason' => $data['reason'],
            'remember_token' => Str::random(60),
        ])->save();

        return back()
            ->with('status', 'Usuario bloqueado.')
            ->with('status_icon', 'shield')
            ->with('status_tone', 'warning');
    }

    public function unblock(User $user): RedirectResponse
    {
        $user->forceFill([
            'blocked_at' => null,
            'blocked_reason' => null,
        ])->save();

        return back()
            ->with('status', 'Usuario desbloqueado.')
            ->with('status_icon', 'shield')
            ->with('status_tone', 'success');
    }

    public function adjust(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'not_in:0'],
            'concept' => ['required', 'string', 'max:120'],
        ]);

        $this->movements->adjust($user, (float) $data['amount'], $data['concept'], $request->user('admin'));

        return back()
            ->with('status', 'Ajuste de saldo registrado.')
            ->with('status_icon', 'money')
            ->with('status_tone', 'success');
    }
}

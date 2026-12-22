<?php

namespace App\Services;

use App\Enums\MovementStatus;
use App\Enums\MovementType;
use App\Models\Admin;
use App\Models\Movement;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class MovementService
{
    public function __construct(private readonly WalletService $wallet) {}

    /**
     * @param  array<string, mixed>  $metadata
     */
    public function requestDeposit(User $user, float $amount, string $method, array $metadata = []): Movement
    {
        $this->assertAmount($amount);

        return Movement::query()->create([
            'user_id' => $user->id,
            'type' => MovementType::Deposito,
            'amount' => $amount,
            'method' => $method,
            'status' => MovementStatus::Pendiente,
            'reference' => strtoupper($method) === 'OXXO' ? 'Depósito vía ficha' : 'Depósito vía '.$method,
            'metadata' => $metadata,
        ]);
    }

    public function attachDepositReceipt(Movement $movement, UploadedFile $file): void
    {
        if (! $movement->requiresOxxoReceipt()) {
            throw ValidationException::withMessages(['ticket' => 'Este movimiento no admite comprobante de depósito.']);
        }

        $disk = Storage::disk('local');
        $previous = $movement->oxxoTicketPath();
        $path = $disk->putFile('receipts/'.$movement->user_id, $file);

        if ($previous !== null && $previous !== $path && $disk->exists($previous)) {
            $disk->delete($previous);
        }

        $metadata = $movement->metadata ?? [];
        $metadata['oxxo'] = array_merge($metadata['oxxo'] ?? [], [
            'ticket_path' => $path,
            'ticket_name' => $file->getClientOriginalName(),
            'ticket_mime' => $file->getClientMimeType(),
            'uploaded_at' => now()->toIso8601String(),
        ]);

        $movement->update(['metadata' => $metadata]);
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    public function requestWithdrawal(User $user, float $amount, string $method, array $metadata = []): Movement
    {
        $this->assertAmount($amount);

        return DB::transaction(function () use ($user, $amount, $method, $metadata) {
            $this->wallet->reserve($user, $amount);

            return Movement::query()->create([
                'user_id' => $user->id,
                'type' => MovementType::Retiro,
                'amount' => $amount,
                'method' => $method,
                'status' => MovementStatus::Pendiente,
                'reference' => 'Retiro vía '.$method,
                'metadata' => $metadata,
            ]);
        });
    }

    public function approve(Movement $movement, Admin $admin): void
    {
        if ($movement->status !== MovementStatus::Pendiente) {
            throw ValidationException::withMessages(['movement' => 'Este movimiento ya fue revisado.']);
        }

        DB::transaction(function () use ($movement, $admin) {
            $movement = Movement::query()->whereKey($movement->id)->lockForUpdate()->first();

            if ($movement->requiresOxxoReceipt() && ! $movement->hasOxxoTicket()) {
                throw ValidationException::withMessages(['movement' => 'No se puede aprobar un depósito sin comprobante.']);
            }

            if ($movement->type === MovementType::Premio) {
                $stake = (float) data_get($movement->metadata, 'stake', $movement->amount);
                $this->wallet->settlePrize($movement->user, $stake, (float) $movement->amount);
                $status = MovementStatus::Acreditado;
            } elseif ($movement->type === MovementType::Retiro) {
                $this->wallet->removeHeld($movement->user, (float) $movement->amount);
                $status = MovementStatus::Aprobado;
            } else {
                $this->wallet->addAvailable($movement->user, (float) $movement->amount);
                $status = MovementStatus::Acreditado;
            }

            $movement->update([
                'status' => $status,
                'balance_after' => $this->wallet->ensure($movement->user)->fresh()->available_balance,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
            ]);
        });
    }

    public function reject(Movement $movement, Admin $admin): void
    {
        if ($movement->status !== MovementStatus::Pendiente) {
            throw ValidationException::withMessages(['movement' => 'Este movimiento ya fue revisado.']);
        }

        DB::transaction(function () use ($movement, $admin) {
            $movement = Movement::query()->whereKey($movement->id)->lockForUpdate()->first();

            if ($movement->type === MovementType::Premio) {
                $stake = (float) data_get($movement->metadata, 'stake', $movement->amount);
                $this->wallet->unreserve($movement->user, $stake);
            } elseif ($movement->type === MovementType::Retiro) {
                $this->wallet->unreserve($movement->user, (float) $movement->amount);
            }

            $movement->update([
                'status' => MovementStatus::Rechazado,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
            ]);
        });
    }

    public function adjust(User $user, float $amount, string $concept, Admin $admin): Movement
    {
        if ($amount == 0.0) {
            throw ValidationException::withMessages(['amount' => 'El ajuste debe ser distinto de cero.']);
        }

        return DB::transaction(function () use ($user, $amount, $concept, $admin) {
            $status = $amount > 0 ? MovementStatus::Acreditado : MovementStatus::Aprobado;

            if ($amount > 0) {
                $this->wallet->addAvailable($user, $amount);
            } else {
                $this->wallet->deductAvailable($user, abs($amount));
            }

            $wallet = $this->wallet->ensure($user)->fresh();

            return Movement::query()->create([
                'user_id' => $user->id,
                'type' => MovementType::Ajuste,
                'amount' => abs($amount),
                'method' => 'Administración',
                'status' => $status,
                'reference' => $concept,
                'balance_after' => $wallet->available_balance,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
            ]);
        });
    }

    private function assertAmount(float $amount): void
    {
        if ($amount < 1) {
            throw ValidationException::withMessages(['amount' => 'El importe debe ser mayor o igual a $1.00.']);
        }
    }
}

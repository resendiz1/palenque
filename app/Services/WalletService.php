<?php

namespace App\Services;

use App\Enums\MovementStatus;
use App\Enums\MovementType;
use App\Models\Movement;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WalletService
{
    public function ensure(User $user): Wallet
    {
        return Wallet::query()->firstOrCreate(['user_id' => $user->id]);
    }

    /**
     * Retiene saldo disponible (disponible -> retenido) y registra el movimiento.
     *
     * @param  array<string, mixed>  $meta
     */
    public function hold(User $user, float $amount, array $meta = [], MovementType $type = MovementType::Apuesta): Movement
    {
        return DB::transaction(function () use ($user, $amount, $meta, $type) {
            $wallet = $this->lockWallet($user);
            $this->assertAvailable($wallet, $amount);

            $wallet->available_balance = round((float) $wallet->available_balance - $amount, 2);
            $wallet->held_balance = round((float) $wallet->held_balance + $amount, 2);
            $wallet->save();

            return $this->record($user, $type, $amount, MovementStatus::Retenido, $wallet, $meta);
        });
    }

    /**
     * Libera saldo retenido (retenido -> disponible) sin comisión.
     *
     * @param  array<string, mixed>  $meta
     */
    public function release(User $user, float $amount, array $meta = [], MovementType $type = MovementType::Reembolso): Movement
    {
        return DB::transaction(function () use ($user, $amount, $meta, $type) {
            $wallet = $this->lockWallet($user);
            $this->assertHeld($wallet, $amount);

            $wallet->held_balance = round((float) $wallet->held_balance - $amount, 2);
            $wallet->available_balance = round((float) $wallet->available_balance + $amount, 2);
            $wallet->save();

            return $this->record($user, $type, $amount, MovementStatus::Acreditado, $wallet, $meta);
        });
    }

    /**
     * Retira saldo retenido definitivamente (se pierde la apuesta o sale de la cuenta).
     */
    public function removeHeld(User $user, float $amount): void
    {
        DB::transaction(function () use ($user, $amount) {
            $wallet = $this->lockWallet($user);
            $this->assertHeld($wallet, $amount);

            $wallet->held_balance = round((float) $wallet->held_balance - $amount, 2);
            $wallet->save();
        });
    }

    /**
     * Reserva saldo disponible (disponible -> retenido) sin registrar movimiento.
     */
    public function reserve(User $user, float $amount): void
    {
        DB::transaction(function () use ($user, $amount) {
            $wallet = $this->lockWallet($user);
            $this->assertAvailable($wallet, $amount);

            $wallet->available_balance = round((float) $wallet->available_balance - $amount, 2);
            $wallet->held_balance = round((float) $wallet->held_balance + $amount, 2);
            $wallet->save();
        });
    }

    /**
     * Libera una reserva (retenido -> disponible) sin registrar movimiento.
     */
    public function unreserve(User $user, float $amount): void
    {
        DB::transaction(function () use ($user, $amount) {
            $wallet = $this->lockWallet($user);
            $this->assertHeld($wallet, $amount);

            $wallet->held_balance = round((float) $wallet->held_balance - $amount, 2);
            $wallet->available_balance = round((float) $wallet->available_balance + $amount, 2);
            $wallet->save();
        });
    }

    public function addAvailable(User $user, float $amount): void
    {
        DB::transaction(function () use ($user, $amount) {
            $wallet = $this->lockWallet($user);
            $wallet->available_balance = round((float) $wallet->available_balance + $amount, 2);
            $wallet->save();
        });
    }

    public function deductAvailable(User $user, float $amount): void
    {
        DB::transaction(function () use ($user, $amount) {
            $wallet = $this->lockWallet($user);
            $this->assertAvailable($wallet, $amount);

            $wallet->available_balance = round((float) $wallet->available_balance - $amount, 2);
            $wallet->save();
        });
    }

    /**
     * Acredita una ganancia: libera la apuesta retenida y suma el premio al disponible.
     *
     * @param  array<string, mixed>  $meta
     */
    public function settleWin(User $user, float $stake, float $payout, array $meta = []): Movement
    {
        return DB::transaction(function () use ($user, $stake, $payout, $meta) {
            $wallet = $this->lockWallet($user);
            $this->assertHeld($wallet, $stake);

            $wallet->held_balance = round((float) $wallet->held_balance - $stake, 2);
            $wallet->available_balance = round((float) $wallet->available_balance + $payout, 2);
            $wallet->save();

            return $this->record($user, MovementType::Premio, $payout, MovementStatus::Acreditado, $wallet, $meta);
        });
    }

    /**
     * Acredita un premio aprobado: libera la apuesta retenida y suma el premio al disponible.
     */
    public function settlePrize(User $user, float $stake, float $payout): Wallet
    {
        return DB::transaction(function () use ($user, $stake, $payout) {
            $wallet = $this->lockWallet($user);
            $this->assertHeld($wallet, $stake);

            $wallet->held_balance = round((float) $wallet->held_balance - $stake, 2);
            $wallet->available_balance = round((float) $wallet->available_balance + $payout, 2);
            $wallet->save();

            return $wallet;
        });
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    public function credit(User $user, float $amount, MovementType $type, MovementStatus $status, array $meta = []): Movement
    {
        return DB::transaction(function () use ($user, $amount, $type, $status, $meta) {
            $wallet = $this->lockWallet($user);
            $wallet->available_balance = round((float) $wallet->available_balance + $amount, 2);
            $wallet->save();

            return $this->record($user, $type, $amount, $status, $wallet, $meta);
        });
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    public function debit(User $user, float $amount, MovementType $type, MovementStatus $status, array $meta = []): Movement
    {
        return DB::transaction(function () use ($user, $amount, $type, $status, $meta) {
            $wallet = $this->lockWallet($user);
            $this->assertAvailable($wallet, $amount);

            $wallet->available_balance = round((float) $wallet->available_balance - $amount, 2);
            $wallet->save();

            return $this->record($user, $type, $amount, $status, $wallet, $meta);
        });
    }

    private function lockWallet(User $user): Wallet
    {
        return Wallet::query()
            ->where('user_id', $user->id)
            ->lockForUpdate()
            ->firstOrCreate(['user_id' => $user->id]);
    }

    private function assertAvailable(Wallet $wallet, float $amount): void
    {
        if ((float) $wallet->available_balance + 0.001 < $amount) {
            throw ValidationException::withMessages([
                'amount' => 'Saldo disponible insuficiente para esta operación.',
            ]);
        }
    }

    private function assertHeld(Wallet $wallet, float $amount): void
    {
        if ((float) $wallet->held_balance + 0.001 < $amount) {
            throw ValidationException::withMessages([
                'amount' => 'Saldo retenido insuficiente para esta operación.',
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    private function record(User $user, MovementType $type, float $amount, MovementStatus $status, Wallet $wallet, array $meta): Movement
    {
        return Movement::query()->create([
            'user_id' => $user->id,
            'type' => $type,
            'amount' => $amount,
            'method' => $meta['method'] ?? 'Saldo',
            'status' => $status,
            'reference' => $meta['reference'] ?? null,
            'balance_after' => $wallet->available_balance,
            'bet_id' => $meta['bet_id'] ?? null,
            'stream_id' => $meta['stream_id'] ?? null,
            'metadata' => $meta['metadata'] ?? null,
            'reviewed_at' => $status === MovementStatus::Retenido ? null : now(),
        ]);
    }
}

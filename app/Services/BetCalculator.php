<?php

namespace App\Services;

use App\Enums\BetModality;
use Illuminate\Validation\ValidationException;

final class BetCalculator
{
    private const SCALE = 100;

    public static function assertPercentage(int $percentage): void
    {
        if ($percentage < BetModality::minPercentage() || $percentage > BetModality::maxPercentage()) {
            throw ValidationException::withMessages([
                'percentage' => 'El porcentaje debe estar entre 60% y 90%.',
            ]);
        }
    }

    public static function toCents(float|int|string $amount): int
    {
        $normalized = trim((string) $amount);

        if (! preg_match('/^-?\d+(?:\.\d{1,2})?$/', $normalized)) {
            throw ValidationException::withMessages([
                'amount' => 'El monto debe tener máximo dos decimales.',
            ]);
        }

        $negative = str_starts_with($normalized, '-');
        $normalized = ltrim($normalized, '+-');
        [$whole, $decimal] = array_pad(explode('.', $normalized, 2), 2, '0');
        $cents = ((int) $whole * self::SCALE) + (int) str_pad($decimal, 2, '0', STR_PAD_RIGHT);

        return $negative ? -$cents : $cents;
    }

    public static function formatCents(int $cents): string
    {
        $sign = $cents < 0 ? '-' : '';
        $absolute = abs($cents);

        return $sign.number_format($absolute / self::SCALE, 2, '.', '');
    }

    public static function fromCents(int $cents): float
    {
        return (float) self::formatCents($cents);
    }

    public static function isValidAmount(float|int|string $amount): bool
    {
        try {
            $cents = self::toCents($amount);
        } catch (ValidationException) {
            return false;
        }

        return $cents > 0;
    }

    public static function terms(float|int|string $amount, int $percentage, BetModality $modality, ?float $commissionRate = null): array
    {
        $stake = self::toCents($amount);

        if ($stake <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'El monto debe ser mayor a cero.',
            ]);
        }

        self::assertPercentage($percentage);

        $percentageAmount = (int) round(($stake * $percentage) / 100, 0, PHP_ROUND_HALF_UP);

        $winProfit = $modality === BetModality::Dar ? $percentageAmount : $stake;
        $lossAmount = $modality === BetModality::Dar ? $stake : $percentageAmount;
        $grossPayoutCents = $stake + $winProfit;
        $commissionCents = $commissionRate === null
            ? 0
            : (int) round(($winProfit * $commissionRate) / 100, 0, PHP_ROUND_HALF_UP);
        $payoutCents = $grossPayoutCents - $commissionCents;
        $netProfitCents = $payoutCents - $stake;

        return [
            'stake_cents' => $stake,
            'percentage_amount_cents' => $percentageAmount,
            'win_profit_cents' => $winProfit,
            'loss_amount_cents' => $lossAmount,
            'gross_payout_cents' => $grossPayoutCents,
            'commission_cents' => $commissionCents,
            'payout_cents' => $payoutCents,
            'refund_cents' => $stake - $lossAmount,
            'net_profit_cents' => $netProfitCents,
            'stake' => self::fromCents($stake),
            'win_profit' => self::fromCents($winProfit),
            'loss_amount' => self::fromCents($lossAmount),
            'gross_payout' => self::fromCents($grossPayoutCents),
            'commission' => self::fromCents($commissionCents),
            'payout' => self::fromCents($payoutCents),
            'refund' => self::fromCents($stake - $lossAmount),
            'net_profit' => self::fromCents($netProfitCents),
        ];
    }

    public static function potential(float|int|string $amount, int $percentage, BetModality $modality): array
    {
        $terms = self::terms($amount, $percentage, $modality);

        return [
            'modality' => $modality->value,
            'percentage' => $percentage,
            'amount' => $terms['stake'],
            'potential_gain' => $terms['win_profit'],
            'potential_loss' => $terms['loss_amount'],
        ];
    }
}

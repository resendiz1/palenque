<?php

use App\Enums\BetModality;
use App\Services\BetCalculator;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

uses(TestCase::class);

it('calculates dar terms with configured percentage', function () {
    $terms = BetCalculator::terms(500, 80, BetModality::Dar);

    expect($terms['win_profit'])->toBe(400.0)
        ->and($terms['loss_amount'])->toBe(500.0)
        ->and($terms['payout'])->toBe(900.0)
        ->and($terms['refund'])->toBe(0.0);
});

it('calculates agarra terms with configured percentage', function () {
    $terms = BetCalculator::terms(500, 80, BetModality::Agarra);

    expect($terms['win_profit'])->toBe(500.0)
        ->and($terms['loss_amount'])->toBe(400.0)
        ->and($terms['payout'])->toBe(1000.0)
        ->and($terms['refund'])->toBe(100.0);
});

it('calculates dar terms with prize commission', function () {
    $terms = BetCalculator::terms(500, 80, BetModality::Dar, 10);

    expect($terms['gross_payout'])->toBe(900.0)
        ->and($terms['commission'])->toBe(40.0)
        ->and($terms['payout'])->toBe(860.0)
        ->and($terms['net_profit'])->toBe(360.0)
        ->and($terms['loss_amount'])->toBe(500.0);
});

it('calculates agarra terms with prize commission', function () {
    $terms = BetCalculator::terms(500, 80, BetModality::Agarra, 10);

    expect($terms['gross_payout'])->toBe(1000.0)
        ->and($terms['commission'])->toBe(50.0)
        ->and($terms['payout'])->toBe(950.0)
        ->and($terms['net_profit'])->toBe(450.0)
        ->and($terms['loss_amount'])->toBe(400.0)
        ->and($terms['refund'])->toBe(100.0);
});

it('supports the full allowed percentage range', function () {
    $min = BetCalculator::terms(1000, 60, BetModality::Dar);
    $max = BetCalculator::terms(1000, 90, BetModality::Dar);

    expect($min['win_profit'])->toBe(600.0)
        ->and($max['win_profit'])->toBe(900.0);
});

it('rejects invalid percentages', function () {
    expect(fn () => BetCalculator::terms(500, 59, BetModality::Dar))->toThrow(ValidationException::class);
    expect(fn () => BetCalculator::terms(500, 91, BetModality::Dar))->toThrow(ValidationException::class);
});

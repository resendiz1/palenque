<?php

use App\Services\ChipFormatter;

it('formats whole chip amounts', function () {
    expect(ChipFormatter::format(0))->toBe('0 fichas')
        ->and(ChipFormatter::format(1))->toBe('1 ficha')
        ->and(ChipFormatter::format(500))->toBe('500 fichas')
        ->and(ChipFormatter::format(1000))->toBe('1,000 fichas');
});

it('keeps decimals when the amount has a fraction', function () {
    expect(ChipFormatter::format(950.5))->toBe('950.50 fichas')
        ->and(ChipFormatter::format('1200.25'))->toBe('1,200.25 fichas');
});

<?php

return [
    'currency' => 'MXN',

    'denominations' => [100, 200, 500, 1000],

    'commission_rate' => (float) env('DERBYS_COMMISSION_RATE', 10),

    'title' => 'PALENQUE',

    'min_age' => 18,
];

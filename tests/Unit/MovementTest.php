<?php

use App\Enums\MovementStatus;
use App\Enums\MovementType;
use App\Models\Movement;
use Tests\TestCase;

uses(TestCase::class);

it('treats deposit, prize and refund as credit', function (MovementType $type) {
    $movement = new Movement(['type' => $type, 'status' => MovementStatus::Aprobado]);

    expect($movement->isCredit())->toBeTrue();
})->with([MovementType::Deposito, MovementType::Premio, MovementType::Reembolso]);

it('treats a credited adjustment as credit', function () {
    $movement = new Movement(['type' => MovementType::Ajuste, 'status' => MovementStatus::Acreditado]);

    expect($movement->isCredit())->toBeTrue();
});

it('treats an approved negative adjustment as debit', function () {
    $movement = new Movement(['type' => MovementType::Ajuste, 'status' => MovementStatus::Aprobado]);

    expect($movement->isCredit())->toBeFalse();
});

it('treats bet and withdrawal as debit', function (MovementType $type) {
    $movement = new Movement(['type' => $type, 'status' => MovementStatus::Aprobado]);

    expect($movement->isCredit())->toBeFalse();
})->with([MovementType::Apuesta, MovementType::Retiro]);

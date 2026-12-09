<?php

use App\Enums\MovementStatus;
use App\Models\Admin;
use App\Services\MovementService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('credits the wallet when a deposit is approved', function () {
    $user = makeUserWithWallet(0);
    $admin = Admin::factory()->create();

    $service = app(MovementService::class);
    $movement = $service->requestDeposit($user, 500, 'TARJETA', ['holder' => 'Titular']);

    expect($movement->status)->toBe(MovementStatus::Pendiente)
        ->and((float) $user->wallet->fresh()->available_balance)->toBe(0.0);

    $service->approve($movement, $admin);

    expect($movement->fresh()->status)->toBe(MovementStatus::Acreditado)
        ->and((float) $user->wallet->fresh()->available_balance)->toBe(500.0)
        ->and($movement->fresh()->reviewed_by)->toBe($admin->id);
});

it('reserves balance on withdrawal and removes it when approved', function () {
    $user = makeUserWithWallet(1000);
    $admin = Admin::factory()->create();

    $service = app(MovementService::class);
    $movement = $service->requestWithdrawal($user, 400, 'BANCO');

    expect((float) $user->wallet->fresh()->available_balance)->toBe(600.0)
        ->and((float) $user->wallet->fresh()->held_balance)->toBe(400.0);

    $service->approve($movement, $admin);

    expect($movement->fresh()->status)->toBe(MovementStatus::Aprobado)
        ->and((float) $user->wallet->fresh()->available_balance)->toBe(600.0)
        ->and((float) $user->wallet->fresh()->held_balance)->toBe(0.0);
});

it('returns reserved balance when a withdrawal is rejected', function () {
    $user = makeUserWithWallet(1000);
    $admin = Admin::factory()->create();

    $service = app(MovementService::class);
    $movement = $service->requestWithdrawal($user, 400, 'BANCO');

    $service->reject($movement, $admin);

    expect($movement->fresh()->status)->toBe(MovementStatus::Rechazado)
        ->and((float) $user->wallet->fresh()->available_balance)->toBe(1000.0)
        ->and((float) $user->wallet->fresh()->held_balance)->toBe(0.0);
});

it('blocks non admin users from the admin dashboard', function () {
    $participant = makeUserWithWallet();

    $this->actingAs($participant)
        ->get(route('admin.dashboard'))
        ->assertRedirect(route('admin.login'));
});

it('allows admins to approve movements through the admin route', function () {
    $user = makeUserWithWallet(0);
    $admin = Admin::factory()->create();

    $movement = app(MovementService::class)->requestDeposit($user, 500, 'SPEI');

    $this->actingAs($admin, 'admin')
        ->post(route('admin.movements.approve', $movement))
        ->assertRedirect();

    expect($movement->fresh()->status)->toBe(MovementStatus::Acreditado)
        ->and((float) $user->wallet->fresh()->available_balance)->toBe(500.0);
});

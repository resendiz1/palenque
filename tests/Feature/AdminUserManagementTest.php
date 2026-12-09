<?php

use App\Enums\MovementStatus;
use App\Enums\MovementType;
use App\Models\Admin;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = Admin::factory()->create();
    $this->participant = makeUserWithWallet(100);
});

it('renders the users index and detail for administrators', function () {
    $this->actingAs($this->admin, 'admin')
        ->get(route('admin.users.index'))
        ->assertOk()
        ->assertSee($this->participant->email);

    $this->actingAs($this->admin, 'admin')
        ->get(route('admin.users.show', $this->participant))
        ->assertOk()
        ->assertSee($this->participant->displayName());
});

it('blocks participants from user management', function () {
    $this->actingAs($this->participant)
        ->get(route('admin.users.index'))
        ->assertRedirect(route('admin.login'));

    $this->actingAs($this->participant)
        ->post(route('admin.users.adjust', $this->participant), ['amount' => 50, 'concept' => 'Prueba'])
        ->assertRedirect(route('admin.login'));
});

it('verifies email, phone and identity', function () {
    $this->actingAs($this->admin, 'admin');

    $this->post(route('admin.users.verify', [$this->participant, 'email']))->assertRedirect();
    $this->post(route('admin.users.verify', [$this->participant, 'phone']))->assertRedirect();
    $this->post(route('admin.users.verify', [$this->participant, 'identity']))->assertRedirect();

    $participant = $this->participant->fresh();

    expect($participant->email_verified_at)->not->toBeNull()
        ->and($participant->phone_verified_at)->not->toBeNull()
        ->and($participant->identity_verified_at)->not->toBeNull();
});

it('credits the wallet when an administrator applies a positive adjustment', function () {
    $this->actingAs($this->admin, 'admin')
        ->post(route('admin.users.adjust', $this->participant), [
            'amount' => 50,
            'concept' => 'Bonificación',
        ])
        ->assertRedirect();

    expect((float) $this->participant->wallet->fresh()->available_balance)->toBe(150.0);

    $this->assertDatabaseHas('movements', [
        'user_id' => $this->participant->id,
        'type' => MovementType::Ajuste->value,
        'amount' => 50,
        'status' => MovementStatus::Acreditado->value,
        'reference' => 'Bonificación',
        'reviewed_by' => $this->admin->id,
    ]);
});

it('debits the wallet when an administrator applies a negative adjustment', function () {
    $this->actingAs($this->admin, 'admin')
        ->post(route('admin.users.adjust', $this->participant), [
            'amount' => -40,
            'concept' => 'Corrección',
        ])
        ->assertRedirect();

    expect((float) $this->participant->wallet->fresh()->available_balance)->toBe(60.0);

    $this->assertDatabaseHas('movements', [
        'user_id' => $this->participant->id,
        'type' => MovementType::Ajuste->value,
        'amount' => 40,
        'status' => MovementStatus::Aprobado->value,
        'reference' => 'Corrección',
    ]);
});

it('rejects zero amount adjustments', function () {
    $this->actingAs($this->admin, 'admin')
        ->post(route('admin.users.adjust', $this->participant), [
            'amount' => 0,
            'concept' => 'Sin cambio',
        ])
        ->assertSessionHasErrors('amount');

    expect((float) $this->participant->wallet->fresh()->available_balance)->toBe(100.0);
});

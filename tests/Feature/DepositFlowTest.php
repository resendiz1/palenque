<?php

use App\Enums\MovementStatus;
use App\Models\Admin;
use App\Models\Movement;
use App\Models\Setting;
use App\Services\MovementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');

    Setting::put('oxxo_clabe', '002180001234567896');
    Setting::put('oxxo_holder', 'Palenque SA de CV');
    Setting::put('oxxo_bank', 'Banamex');
});

it('rejects card deposits', function () {
    $user = makeUserWithWallet(0);

    $this->actingAs($user)
        ->post(route('account.deposit'), [
            'amount' => 500,
            'method' => 'tarjeta',
            'holder' => 'Ana Pérez',
            'card_number' => '4242 4242 4242 4242',
            'card_expiry' => now()->addYears(5)->format('m/y'),
            'card_cvv' => '123',
        ])
        ->assertSessionHasErrors('method');

    expect(Movement::query()->count())->toBe(0);
});

it('shows the deposit-only modal without card fields', function () {
    $user = makeUserWithWallet(0);

    $this->actingAs($user)
        ->get(route('account.index'))
        ->assertOk()
        ->assertSee('Ficha de depósito')
        ->assertSee('Solicitar depósito')
        ->assertDontSee('name="card_number"', false)
        ->assertDontSee('name="card_expiry"', false)
        ->assertDontSee('name="card_cvv"', false)
        ->assertDontSee('Como aparece en la tarjeta');
});

it('blocks deposits until the account is configured', function () {
    Setting::query()->delete();
    $user = makeUserWithWallet(0);

    $this->actingAs($user)
        ->get(route('account.index'))
        ->assertOk()
        ->assertSee('El depósito aún no está disponible.')
        ->assertSee('disabled', false);

    $this->actingAs($user)
        ->post(route('account.deposit'), ['amount' => 300, 'method' => 'oxxo'])
        ->assertSessionHasErrors('method');

    expect(Movement::query()->count())->toBe(0);
});

it('creates a deposit ficha using the configured account', function () {
    $user = makeUserWithWallet(0);

    $response = $this->actingAs($user)
        ->post(route('account.deposit'), ['amount' => 300, 'method' => 'oxxo']);

    $movement = Movement::query()->sole();

    $response->assertRedirect(route('account.deposit.ticket', $movement));

    expect($movement->method)->toBe('OXXO')
        ->and($movement->status)->toBe(MovementStatus::Pendiente)
        ->and($movement->reference)->toBe('Depósito vía ficha')
        ->and($movement->metadata['oxxo']['clabe'])->toBe('002180001234567896')
        ->and($movement->metadata['oxxo']['holder'])->toBe('Palenque SA de CV')
        ->and($movement->metadata['oxxo']['bank'])->toBe('Banamex')
        ->and($movement->oxxoTicketPath())->toBeNull();
});

it('requires a receipt before approving a deposit', function () {
    $user = makeUserWithWallet(0);
    $admin = Admin::factory()->create();

    $movement = app(MovementService::class)->requestDeposit($user, 300, 'OXXO', [
        'oxxo' => ['clabe' => '002180001234567896', 'holder' => 'Palenque', 'bank' => 'Banamex', 'ticket_path' => null],
    ]);

    $this->actingAs($admin, 'admin')
        ->post(route('admin.movements.approve', $movement))
        ->assertSessionHasErrors('movement');

    expect($movement->fresh()->status)->toBe(MovementStatus::Pendiente)
        ->and((float) $user->wallet->fresh()->available_balance)->toBe(0.0);
});

it('stores a receipt privately and lets admins approve it', function () {
    $user = makeUserWithWallet(0);
    $admin = Admin::factory()->create();

    $movement = app(MovementService::class)->requestDeposit($user, 300, 'OXXO', [
        'oxxo' => ['clabe' => '002180001234567896', 'holder' => 'Palenque', 'bank' => 'Banamex', 'ticket_path' => null],
    ]);

    $this->actingAs($user)
        ->post(route('account.deposit.receipt', $movement), [
            'ticket' => UploadedFile::fake()->image('comprobante.jpg'),
        ])
        ->assertRedirect(route('account.index'));

    $movement->refresh();
    $path = $movement->oxxoTicketPath();

    expect($path)->not->toBeNull();

    Storage::disk('local')->assertExists($path);

    $this->actingAs($admin, 'admin')
        ->post(route('admin.movements.approve', $movement))
        ->assertRedirect();

    expect($movement->fresh()->status)->toBe(MovementStatus::Acreditado)
        ->and((float) $user->wallet->fresh()->available_balance)->toBe(300.0);
});

it('rejects receipt uploads from a different user', function () {
    $owner = makeUserWithWallet(0);
    $intruder = makeUserWithWallet(0);

    $movement = app(MovementService::class)->requestDeposit($owner, 300, 'OXXO', [
        'oxxo' => ['clabe' => '002180001234567896', 'holder' => 'Palenque', 'bank' => 'Banamex', 'ticket_path' => null],
    ]);

    $this->actingAs($intruder)
        ->post(route('account.deposit.receipt', $movement), [
            'ticket' => UploadedFile::fake()->image('comprobante.jpg'),
        ])
        ->assertForbidden();

    expect($movement->fresh()->oxxoTicketPath())->toBeNull();
});

it('serves the private receipt to admins', function () {
    $user = makeUserWithWallet(0);
    $admin = Admin::factory()->create();

    $movement = app(MovementService::class)->requestDeposit($user, 300, 'OXXO', [
        'oxxo' => ['clabe' => '002180001234567896', 'holder' => 'Palenque', 'bank' => 'Banamex', 'ticket_path' => null],
    ]);

    app(MovementService::class)->attachDepositReceipt($movement, UploadedFile::fake()->image('comprobante.jpg'));

    $this->actingAs($admin, 'admin')
        ->get(route('admin.movements.receipt', $movement))
        ->assertOk();
});

it('prevents participants from downloading receipts', function () {
    $user = makeUserWithWallet(0);

    $movement = app(MovementService::class)->requestDeposit($user, 300, 'OXXO', [
        'oxxo' => ['clabe' => '002180001234567896', 'holder' => 'Palenque', 'bank' => 'Banamex', 'ticket_path' => null],
    ]);

    app(MovementService::class)->attachDepositReceipt($movement, UploadedFile::fake()->image('comprobante.jpg'));

    $this->actingAs($user)
        ->get(route('admin.movements.receipt', $movement))
        ->assertRedirect(route('admin.login'));
});

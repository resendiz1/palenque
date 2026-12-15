<?php

use App\Enums\MovementStatus;
use App\Models\Admin;
use App\Models\Movement;
use App\Services\MovementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');

    $this->admin = Admin::factory()->create();
    $this->user = makeUserWithWallet(0);
});

function makeAdminOxxoMovement($user): Movement
{
    return app(MovementService::class)->requestDeposit($user, 300, 'OXXO', [
        'oxxo' => [
            'clabe' => '002180001234567896',
            'holder' => 'Palenque SA de CV',
            'bank' => 'Banamex',
            'ticket_path' => null,
        ],
    ]);
}

it('shows an image icon that opens the receipt in a modal', function () {
    $movement = makeAdminOxxoMovement($this->user);
    app(MovementService::class)->attachDepositReceipt($movement, UploadedFile::fake()->image('ticket.png'));

    $this->actingAs($this->admin, 'admin')
        ->get(route('admin.movements.index'))
        ->assertOk()
        ->assertSee('data-receipt-type="image"', false)
        ->assertSee('data-receipt-url="'.route('admin.movements.receipt', $movement).'"', false)
        ->assertSee('receipt-dialog', false);
});

it('shows a pdf icon that opens the receipt in a modal', function () {
    $movement = makeAdminOxxoMovement($this->user);
    app(MovementService::class)->attachDepositReceipt(
        $movement,
        UploadedFile::fake()->create('ticket.pdf', 100, 'application/pdf'),
    );

    $this->actingAs($this->admin, 'admin')
        ->get(route('admin.movements.index'))
        ->assertOk()
        ->assertSee('data-receipt-type="pdf"', false)
        ->assertSee('data-receipt-url="'.route('admin.movements.receipt', $movement).'"', false)
        ->assertSee('PDF');
});

it('warns when the oxxo deposit has no receipt', function () {
    makeAdminOxxoMovement($this->user);

    $this->actingAs($this->admin, 'admin')
        ->get(route('admin.movements.index'))
        ->assertOk()
        ->assertSee('No se ha subido');
});

it('shows a dash for movements that do not require a receipt', function () {
    app(MovementService::class)->requestDeposit($this->user, 500, 'TARJETA', ['holder' => 'Titular']);

    $this->actingAs($this->admin, 'admin')
        ->get(route('admin.movements.index'))
        ->assertOk()
        ->assertSee('—');
});

it('shows the method and receipt on the admin dashboard', function () {
    $movement = makeAdminOxxoMovement($this->user);
    app(MovementService::class)->attachDepositReceipt($movement, UploadedFile::fake()->image('ticket.png'));

    $this->actingAs($this->admin, 'admin')
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Depósito')
        ->assertSee('data-receipt-url="'.route('admin.movements.receipt', $movement).'"', false)
        ->assertSee('data-receipt-type="image"', false)
        ->assertSee(route('admin.movements.approve', $movement), false);
});

it('blocks approving an oxxo deposit without receipt on the admin dashboard', function () {
    $movement = makeAdminOxxoMovement($this->user);

    $this->actingAs($this->admin, 'admin')
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Falta comprobante')
        ->assertDontSee(route('admin.movements.approve', $movement), false)
        ->assertSee(route('admin.movements.reject', $movement), false);
});

it('does not require a receipt for non oxxo movements on the admin dashboard', function () {
    $movement = app(MovementService::class)->requestDeposit($this->user, 500, 'TARJETA', ['holder' => 'Titular']);

    $this->actingAs($this->admin, 'admin')
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Tarjeta')
        ->assertSee(route('admin.movements.approve', $movement), false)
        ->assertSee('—');
});

it('refuses to approve when the receipt file is missing from storage', function () {
    $movement = makeAdminOxxoMovement($this->user);

    $metadata = $movement->metadata;
    $metadata['oxxo']['ticket_path'] = 'receipts/missing.pdf';
    $movement->update(['metadata' => $metadata]);

    $this->actingAs($this->admin, 'admin')
        ->post(route('admin.movements.approve', $movement))
        ->assertSessionHasErrors('movement');

    expect($movement->fresh()->status)->toBe(MovementStatus::Pendiente);
});

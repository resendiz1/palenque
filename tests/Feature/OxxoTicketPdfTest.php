<?php

use App\Models\Movement;
use App\Models\Setting;
use App\Services\MovementService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    Setting::put('oxxo_clabe', '002180001234567896');
    Setting::put('oxxo_holder', 'Palenque SA de CV');
    Setting::put('oxxo_bank', 'Banamex');
});

function makeOxxoDeposit($user, float $amount = 300): Movement
{
    return app(MovementService::class)->requestDeposit($user, $amount, 'OXXO', [
        'oxxo' => [
            'clabe' => '002180001234567896',
            'holder' => 'Palenque SA de CV',
            'bank' => 'Banamex',
            'ticket_path' => null,
        ],
    ]);
}

it('returns the oxxo ficha as an inline pdf for the owner', function () {
    $user = makeUserWithWallet(0);
    $movement = makeOxxoDeposit($user);

    $response = $this->actingAs($user)
        ->get(route('account.deposit.ticket', $movement));

    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('application/pdf')
        ->and((string) $response->getContent())->toStartWith('%PDF')
        ->and($response->headers->get('content-disposition'))->toContain('ficha-deposito-');
});

it('forbids other users from viewing the ficha', function () {
    $owner = makeUserWithWallet(0);
    $other = makeUserWithWallet(0);
    $movement = makeOxxoDeposit($owner);

    $this->actingAs($other)
        ->get(route('account.deposit.ticket', $movement))
        ->assertForbidden();
});

it('returns not found for non oxxo movements', function () {
    $user = makeUserWithWallet(0);
    $movement = app(MovementService::class)->requestDeposit($user, 300, 'TARJETA', [
        'holder' => 'Ana Pérez',
        'card_last4' => '4242',
        'card_expiry' => '12/30',
    ]);

    $this->actingAs($user)
        ->get(route('account.deposit.ticket', $movement))
        ->assertNotFound();
});

it('returns the ficha url as json for ajax deposit requests', function () {
    $user = makeUserWithWallet(0);

    $response = $this->actingAs($user)
        ->postJson(route('account.deposit'), ['amount' => 300, 'method' => 'oxxo'])
        ->assertOk();

    $movement = Movement::query()->sole();

    $response
        ->assertJsonPath('open', route('account.deposit.ticket', $movement))
        ->assertJsonPath('reload', true)
        ->assertSessionHas('status', 'Depósito registrado. Queda pendiente de aprobación administrativa.');
});

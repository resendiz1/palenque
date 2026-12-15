<?php

use App\Models\Admin;
use App\Models\Stream;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('returns validation errors as json when publishing a stream without embed', function () {
    $admin = Admin::factory()->create();
    $stream = Stream::factory()->create();

    $this->actingAs($admin, 'admin')
        ->postJson(route('admin.streams.publish', $stream), [])
        ->assertStatus(422)
        ->assertJsonValidationErrors('embed');
});

it('returns validation errors as json for an invalid oxxo account', function () {
    $admin = Admin::factory()->create();

    $this->actingAs($admin, 'admin')
        ->putJson(route('admin.settings.update'), [
            'oxxo_clabe' => '123456789012345678',
            'oxxo_holder' => 'Palenque SA de CV',
            'oxxo_bank' => 'Banamex',
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('oxxo_clabe');
});

it('returns validation errors as json when deposits are not configured', function () {
    $participant = makeUserWithWallet();

    $this->actingAs($participant)
        ->postJson(route('account.deposit'), [
            'amount' => 100,
            'method' => 'oxxo',
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('method');
});

it('rejects card deposits as invalid method', function () {
    $participant = makeUserWithWallet();

    $this->actingAs($participant)
        ->postJson(route('account.deposit'), [
            'amount' => 100,
            'method' => 'tarjeta',
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('method');
});

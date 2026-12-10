<?php

use App\Models\Admin;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('lets admins configure the oxxo account', function () {
    $admin = Admin::factory()->create();

    $this->actingAs($admin, 'admin')
        ->put(route('admin.settings.update'), [
            'oxxo_clabe' => '002180001234567896',
            'oxxo_holder' => 'Palenque SA de CV',
            'oxxo_bank' => 'Banamex',
        ])
        ->assertRedirect();

    expect(Setting::get('oxxo_clabe'))->toBe('002180001234567896')
        ->and(Setting::get('oxxo_holder'))->toBe('Palenque SA de CV')
        ->and(Setting::get('oxxo_bank'))->toBe('Banamex');
});

it('rejects an invalid clabe when configuring oxxo', function () {
    $admin = Admin::factory()->create();

    $this->actingAs($admin, 'admin')
        ->put(route('admin.settings.update'), [
            'oxxo_clabe' => '123456789012345678',
            'oxxo_holder' => 'Palenque SA de CV',
            'oxxo_bank' => 'Banamex',
        ])
        ->assertSessionHasErrors('oxxo_clabe');

    expect(Setting::get('oxxo_clabe'))->toBeNull();
});

it('prevents participants from opening the admin settings', function () {
    $participant = makeUserWithWallet();

    $this->actingAs($participant)
        ->get(route('admin.settings.edit'))
        ->assertRedirect(route('admin.login'));
});

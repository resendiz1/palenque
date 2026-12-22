<?php

use App\Models\Admin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = Admin::factory()->create();
    $this->participant = makeUserWithWallet(100);
});

it('blocks and unblocks a user with a reason', function () {
    $this->actingAs($this->admin, 'admin')
        ->post(route('admin.users.block', $this->participant), [
            'reason' => 'Incumplimiento de reglas',
        ])
        ->assertRedirect();

    $participant = $this->participant->fresh();

    expect($participant->isBlocked())->toBeTrue()
        ->and($participant->blocked_reason)->toBe('Incumplimiento de reglas')
        ->and($participant->blocked_at)->not->toBeNull();

    $this->actingAs($this->admin, 'admin')
        ->post(route('admin.users.unblock', $this->participant))
        ->assertRedirect();

    $participant = $this->participant->fresh();

    expect($participant->isBlocked())->toBeFalse()
        ->and($participant->blocked_reason)->toBeNull();
});

it('requires a reason to block a user', function () {
    $this->actingAs($this->admin, 'admin')
        ->post(route('admin.users.block', $this->participant), ['reason' => ''])
        ->assertSessionHasErrors('reason');

    expect($this->participant->fresh()->isBlocked())->toBeFalse();
});

it('shows blocked status and reason in the users admin', function () {
    $this->participant->forceFill([
        'blocked_at' => now(),
        'blocked_reason' => 'Actividad sospechosa',
    ])->save();

    $this->actingAs($this->admin, 'admin')
        ->get(route('admin.users.index'))
        ->assertOk()
        ->assertSee('Bloqueado')
        ->assertSee('Desbloquear');

    $this->actingAs($this->admin, 'admin')
        ->get(route('admin.users.show', $this->participant))
        ->assertOk()
        ->assertSee('Bloqueado')
        ->assertSee('Actividad sospechosa');
});

it('prevents a blocked user from logging in', function () {
    $user = User::factory()->blocked('Fraude')->create(['password' => 'password']);

    $response = $this->post(route('login'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $response->assertSessionHasErrors('email');
    $this->assertGuest('web');
});

it('logs out a blocked user on the next request', function () {
    $user = User::factory()->create();
    $user->forceFill([
        'blocked_at' => now(),
        'blocked_reason' => 'Incumplimiento',
    ])->save();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertRedirect(route('login'));

    $this->assertGuest('web');
});

it('allows a user to log in again after being unblocked', function () {
    $user = User::factory()->blocked('Temporal')->create(['password' => 'password']);

    $this->post(route('login'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertSessionHasErrors('email');

    $user->forceFill(['blocked_at' => null, 'blocked_reason' => null])->save();

    $this->post(route('login'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($user);
});

it('prevents participants from blocking users', function () {
    $this->actingAs($this->participant)
        ->post(route('admin.users.block', $this->participant), ['reason' => 'No autorizado'])
        ->assertRedirect(route('admin.login'));

    expect($this->participant->fresh()->isBlocked())->toBeFalse();
});

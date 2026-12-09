<?php

use App\Models\Admin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('registers a participant with an initial wallet', function () {
    $response = $this->post(route('register'), [
        'first_name' => 'Ana',
        'last_name' => 'Prueba',
        'email' => 'ana@example.test',
        'phone' => '+52 55 1234 5678',
        'birthdate' => now()->subYears(25)->format('Y-m-d'),
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'terms' => '1',
    ]);

    $response->assertRedirect(route('dashboard'));

    $user = User::query()->where('email', 'ana@example.test')->firstOrFail();

    expect($user->wallet)->not->toBeNull()
        ->and((float) $user->wallet->available_balance)->toBe(0.0);

    $this->assertAuthenticatedAs($user);
});

it('rejects registration when the user is under age', function () {
    $response = $this->from(route('register'))->post(route('register'), [
        'first_name' => 'Menor',
        'last_name' => 'Prueba',
        'email' => 'menor@example.test',
        'birthdate' => now()->subYears(15)->format('Y-m-d'),
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'terms' => '1',
    ]);

    $response->assertSessionHasErrors('birthdate');
    $this->assertGuest();

    expect(User::query()->where('email', 'menor@example.test')->exists())->toBeFalse();
});

it('renders the authentication screens', function () {
    $this->get(route('login'))->assertOk();
    $this->get(route('admin.login'))->assertOk();
    $this->get(route('register'))->assertOk();
    $this->get(route('password.request'))->assertOk();
});

it('logs in a participant with valid credentials', function () {
    $user = User::factory()->create(['password' => 'password']);

    $this->post(route('login'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($user);
});

it('logs in an administrator through the admin guard', function () {
    $admin = Admin::factory()->create(['password' => 'password']);

    $this->post(route('admin.login'), [
        'email' => $admin->email,
        'password' => 'password',
    ])->assertRedirect(route('admin.dashboard'));

    $this->assertAuthenticatedAs($admin, 'admin');
    $this->assertGuest('web');
});

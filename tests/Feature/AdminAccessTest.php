<?php

use App\Models\Admin;
use App\Models\Stream;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = Admin::factory()->create();
    $this->participant = makeUserWithWallet(1000);
    $this->stream = Stream::factory()->live()->create();
});

it('redirects admins away from personal participant pages', function () {
    $this->actingAs($this->admin, 'admin');

    $urls = [
        route('dashboard'),
        route('bets.index'),
        route('history.index'),
        route('account.index'),
    ];

    foreach ($urls as $url) {
        $this->get($url)->assertRedirect(route('admin.dashboard'));
    }
});

it('does not allow admins to place bets', function () {
    $this->actingAs($this->admin, 'admin')
        ->post(route('bets.store', $this->stream), ['side' => 'rojo', 'amount' => 500])
        ->assertRedirect(route('admin.dashboard'));

    $this->assertDatabaseCount('bets', 0);
});

it('does not allow admins to comment on rooms', function () {
    $this->actingAs($this->admin, 'admin')
        ->post(route('comments.store', $this->stream), ['body' => 'Comentario de admin'])
        ->assertRedirect(route('admin.dashboard'));

    $this->assertDatabaseCount('room_comments', 0);
});

it('does not allow admins to request deposits or withdrawals', function () {
    $this->actingAs($this->admin, 'admin');

    $this->post(route('account.deposit'), ['amount' => 500, 'method' => 'tarjeta'])
        ->assertRedirect(route('admin.dashboard'));

    $this->post(route('account.withdraw'), ['amount' => 100, 'method' => 'banco'])
        ->assertRedirect(route('admin.dashboard'));

    $this->assertDatabaseCount('movements', 0);
});

it('allows admins to spectate streams in read-only mode', function () {
    $this->actingAs($this->admin, 'admin')
        ->get(route('streams.index'))
        ->assertOk();

    $this->actingAs($this->admin, 'admin')
        ->get(route('streams.show', $this->stream))
        ->assertOk()
        ->assertSee('Modo administrador: solo lectura');
});

it('still allows participants to place bets', function () {
    $this->actingAs($this->participant)
        ->get(route('dashboard'))
        ->assertOk();

    $this->actingAs($this->participant)
        ->post(route('bets.store', $this->stream), ['side' => 'rojo', 'amount' => 500])
        ->assertRedirect(route('streams.show', $this->stream));

    $this->assertDatabaseCount('bets', 1);
});

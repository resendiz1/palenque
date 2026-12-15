<?php

use App\Enums\BetSide;
use App\Enums\BetStatus;
use App\Models\Admin;
use App\Models\Stream;
use App\Services\BetService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('shows bet amounts and denominations in chips inside the room', function () {
    $user = makeUserWithWallet(1000);
    $stream = Stream::factory()->live()->create();

    app(BetService::class)->createOffer($user, $stream, BetSide::Rojo, 500);

    $this->actingAs($user)
        ->get(route('streams.show', $stream))
        ->assertOk()
        ->assertSee('500 fichas')
        ->assertSee('100 fichas')
        ->assertSee('1,000 fichas');
});

it('shows bet amounts and payouts in chips on the bets page', function () {
    $user = makeUserWithWallet(1000);
    $stream = Stream::factory()->live()->create();

    $bet = app(BetService::class)->createOffer($user, $stream, BetSide::Rojo, 500);
    $bet->update(['status' => BetStatus::Emparejada, 'payout' => 950]);

    $this->actingAs($user)
        ->get(route('bets.index'))
        ->assertOk()
        ->assertSee('500 fichas')
        ->assertSee('950 fichas');
});

it('shows bet amounts in chips on the admin user page', function () {
    $admin = Admin::factory()->create();
    $user = makeUserWithWallet(1000);
    $stream = Stream::factory()->live()->create();

    app(BetService::class)->createOffer($user, $stream, BetSide::Rojo, 500);

    $this->actingAs($admin, 'admin')
        ->get(route('admin.users.show', $user))
        ->assertOk()
        ->assertSee('500 fichas');
});

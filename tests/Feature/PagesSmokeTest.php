<?php

use App\Enums\BetSide;
use App\Enums\BetStatus;
use App\Models\Admin;
use App\Models\Bet;
use App\Models\Stream;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = makeUserWithWallet(1000);
    $this->stream = Stream::factory()->live()->create([
        'code' => '#0100',
        'title' => 'Enfrentamiento de prueba',
    ]);

    Bet::factory()->create([
        'stream_id' => $this->stream->id,
        'user_id' => $this->user->id,
        'side' => BetSide::Rojo,
        'amount' => 500,
        'status' => BetStatus::Pendiente,
    ]);
});

it('renders every participant page for an authenticated user', function () {
    $this->actingAs($this->user);

    $urls = [
        route('dashboard'),
        route('streams.index'),
        route('streams.show', $this->stream),
        route('bets.index'),
        route('history.index'),
        route('account.index'),
        route('profile.edit'),
        route('two-factor.setup'),
        route('help'),
    ];

    foreach ($urls as $url) {
        $this->get($url)->assertOk();
    }
});

it('renders the admin dashboard for an administrator', function () {
    $admin = Admin::factory()->create();

    $this->actingAs($admin, 'admin')
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('#0100');
});

it('renders the admin management pages for an administrator', function () {
    $admin = Admin::factory()->create();

    $this->actingAs($admin, 'admin')
        ->get(route('admin.movements.index'))
        ->assertOk();

    $this->actingAs($admin, 'admin')
        ->get(route('admin.streams.index'))
        ->assertOk()
        ->assertSee('#0100')
        ->assertSee('PALENQUE')
        ->assertDontSee("DERBY'S")
        ->assertSee('id="open-stream-form"', false)
        ->assertSee('id="stream-dialog"', false);

    $this->actingAs($admin, 'admin')
        ->get(route('admin.users.index'))
        ->assertOk()
        ->assertSee($this->user->email);

    $this->actingAs($admin, 'admin')
        ->get(route('admin.users.show', $this->user))
        ->assertOk();
});

it('stores a room comment from a participant', function () {
    $this->actingAs($this->user)
        ->post(route('comments.store', $this->stream), ['body' => 'Vamos con el rojo.'])
        ->assertRedirect(route('streams.show', $this->stream));

    $this->assertDatabaseHas('room_comments', [
        'stream_id' => $this->stream->id,
        'user_id' => $this->user->id,
        'body' => 'Vamos con el rojo.',
    ]);
});

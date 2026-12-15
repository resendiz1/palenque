<?php

use App\Enums\BetSide;
use App\Enums\MovementStatus;
use App\Enums\MovementType;
use App\Enums\StreamPlatform;
use App\Enums\StreamStatus;
use App\Models\Admin;
use App\Models\Movement;
use App\Models\Stream;
use App\Services\BetService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = Admin::factory()->create();
});

function matchedStream(float $commission = 10): array
{
    $stream = Stream::factory()->live()->create([
        'commission_rate' => $commission,
        'embed_src' => 'https://www.youtube.com/embed/dQw4w9WgXcQ',
        'platform' => StreamPlatform::YouTube,
    ]);

    $winner = makeUserWithWallet(1000);
    $loser = makeUserWithWallet(1000);

    $bets = app(BetService::class);
    $bets->createOffer($winner, $stream, BetSide::Rojo, 500);
    $bets->createOffer($loser, $stream, BetSide::Verde, 500);

    return [$stream, $winner, $loser];
}

it('moves a stream from scheduled to open bets to confirming the winner', function () {
    $stream = Stream::factory()->create([
        'embed_src' => 'https://www.youtube.com/embed/dQw4w9WgXcQ',
        'platform' => StreamPlatform::YouTube,
    ]);

    $this->actingAs($this->admin, 'admin')
        ->post(route('admin.streams.publish', $stream))
        ->assertRedirect();

    expect($stream->fresh()->status)->toBe(StreamStatus::ApuestasAbiertas)
        ->and($stream->fresh()->acceptsOffers())->toBeTrue();

    $this->actingAs($this->admin, 'admin')
        ->post(route('admin.streams.close', $stream))
        ->assertRedirect();

    expect($stream->fresh()->status)->toBe(StreamStatus::ConfirmandoGanador)
        ->and($stream->fresh()->acceptsOffers())->toBeFalse();
});

it('shows the winner preview with commission and payout before publishing', function () {
    [$stream, $winner] = matchedStream();

    $stream->update(['status' => StreamStatus::ConfirmandoGanador]);

    $this->actingAs($this->admin, 'admin')
        ->get(route('admin.results.confirm', ['stream' => $stream, 'result' => 'rojo']))
        ->assertOk()
        ->assertSee($winner->displayName())
        ->assertSee('950 fichas')
        ->assertSee('50 fichas')
        ->assertSee('Confirmar Rojo y publicar');
});

it('confirms the winner and creates a pending prize movement', function () {
    [$stream, $winner] = matchedStream();

    $stream->update(['status' => StreamStatus::ConfirmandoGanador]);

    $this->actingAs($this->admin, 'admin')
        ->post(route('admin.results.store', $stream), ['result' => 'rojo'])
        ->assertRedirect(route('admin.streams.index', ['stream' => $stream->id]));

    $prize = Movement::query()
        ->where('user_id', $winner->id)
        ->where('type', MovementType::Premio)
        ->sole();

    expect($stream->fresh()->status)->toBe(StreamStatus::Finalizada)
        ->and($prize->status)->toBe(MovementStatus::Pendiente)
        ->and((float) $prize->amount)->toBe(950.0);
});

it('shows the draw commission split across both sides in the preview', function () {
    [$stream] = matchedStream();

    $stream->update(['status' => StreamStatus::ConfirmandoGanador]);

    $this->actingAs($this->admin, 'admin')
        ->get(route('admin.results.confirm', ['stream' => $stream, 'result' => 'empate']))
        ->assertOk()
        ->assertSee('Tablas: 5% (2.5% por lado)')
        ->assertSee('25 fichas')
        ->assertSee('975 fichas')
        ->assertSee('487.50 fichas')
        ->assertSee('12.50 fichas');
});

it('does not allow confirming the winner before closing bets', function () {
    $stream = Stream::factory()->live()->create();

    $this->actingAs($this->admin, 'admin')
        ->get(route('admin.results.confirm', ['stream' => $stream, 'result' => 'rojo']))
        ->assertRedirect(route('admin.streams.index', ['stream' => $stream->id]))
        ->assertSessionHasErrors('result');
});

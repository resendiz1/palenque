<?php

use App\Enums\BetSide;
use App\Enums\MovementStatus;
use App\Enums\MovementType;
use App\Enums\StreamPlatform;
use App\Enums\StreamRoundStatus;
use App\Enums\StreamStatus;
use App\Models\Admin;
use App\Models\Movement;
use App\Models\PlatformWallet;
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

    $stream->refresh()->load('activeRound');

    expect($stream->status)->toBe(StreamStatus::EnVivo)
        ->and($stream->activeRound?->status)->toBe(StreamRoundStatus::ApuestasAbiertas)
        ->and($stream->acceptsOffers())->toBeTrue();

    $this->actingAs($this->admin, 'admin')
        ->post(route('admin.rounds.close', $stream->activeRound))
        ->assertRedirect();

    expect($stream->fresh()->activeRoundModel()?->status)->toBe(StreamRoundStatus::ConfirmandoGanador)
        ->and($stream->fresh()->acceptsOffers())->toBeFalse();
});

it('shows the winner preview with commission and payout before publishing', function () {
    [$stream, $winner] = matchedStream();
    $round = $stream->currentRoundModel();
    $round->update(['status' => StreamRoundStatus::ConfirmandoGanador, 'closed_at' => now()]);

    $this->actingAs($this->admin, 'admin')
        ->get(route('admin.results.confirm', ['round' => $round, 'result' => 'rojo']))
        ->assertOk()
        ->assertSee($winner->displayName())
        ->assertSee('950 fichas')
        ->assertSee('50 fichas')
        ->assertSee('Confirmar Rojo y publicar');
});

it('confirms the winner and pays the prize immediately', function () {
    [$stream, $winner] = matchedStream();
    $round = $stream->currentRoundModel();
    $round->update(['status' => StreamRoundStatus::ConfirmandoGanador, 'closed_at' => now()]);

    $this->actingAs($this->admin, 'admin')
        ->post(route('admin.results.store', $round), ['result' => 'rojo'])
        ->assertRedirect(route('admin.streams.index', ['stream' => $stream->id]));

    $prize = Movement::query()
        ->where('user_id', $winner->id)
        ->where('type', MovementType::Premio)
        ->sole();

    expect($stream->fresh()->status)->toBe(StreamStatus::EnVivo)
        ->and($stream->fresh()->currentRoundModel()?->status)->toBe(StreamRoundStatus::Finalizada)
        ->and($prize->status)->toBe(MovementStatus::Acreditado)
        ->and((float) $prize->amount)->toBe(950.0)
        ->and((float) $winner->wallet->fresh()->available_balance)->toBe(1450.0)
        ->and((float) $winner->wallet->fresh()->held_balance)->toBe(0.0)
        ->and((float) PlatformWallet::query()->sole()->available_balance)->toBe(50.0);
});

it('shows the draw commission split across both sides in the preview', function () {
    [$stream] = matchedStream();
    $round = $stream->currentRoundModel();
    $round->update(['status' => StreamRoundStatus::ConfirmandoGanador, 'closed_at' => now()]);

    $this->actingAs($this->admin, 'admin')
        ->get(route('admin.results.confirm', ['round' => $round, 'result' => 'empate']))
        ->assertOk()
        ->assertSee('Tablas: 5% (2.5% por lado)')
        ->assertSee('25 fichas')
        ->assertSee('975 fichas')
        ->assertSee('487.50 fichas')
        ->assertSee('12.50 fichas');
});

it('allows confirming the winner directly from open bets', function () {
    [$stream, $winner] = matchedStream();
    $round = $stream->currentRoundModel();

    $this->actingAs($this->admin, 'admin')
        ->post(route('admin.results.store', $round), ['result' => 'rojo'])
        ->assertRedirect(route('admin.streams.index', ['stream' => $stream->id]));

    expect($stream->fresh()->status)->toBe(StreamStatus::EnVivo)
        ->and($stream->fresh()->currentRoundModel()?->status)->toBe(StreamRoundStatus::Finalizada)
        ->and((float) $winner->wallet->fresh()->available_balance)->toBe(1450.0)
        ->and((float) $winner->wallet->fresh()->held_balance)->toBe(0.0)
        ->and((float) PlatformWallet::query()->sole()->available_balance)->toBe(50.0);
});

it('allows opening a new round and settling it separately', function () {
    [$stream] = matchedStream();
    $round = $stream->currentRoundModel();

    $this->actingAs($this->admin, 'admin')->post(route('admin.results.store', $round), ['result' => 'rojo'])->assertRedirect();

    $this->actingAs($this->admin, 'admin')->post(route('admin.streams.rounds.open', $stream))->assertRedirect();
    $stream->refresh();
    $round2 = $stream->activeRoundModel();

    expect($round2)->not->toBeNull()
        ->and($round2->number)->toBe(2)
        ->and($round2->status)->toBe(StreamRoundStatus::ApuestasAbiertas);

    $a = makeUserWithWallet(1000);
    $b = makeUserWithWallet(1000);
    $bets = app(BetService::class);
    $bets->createOffer($a, $stream, BetSide::Rojo, 200);
    $bets->createOffer($b, $stream, BetSide::Verde, 200);

    $this->actingAs($this->admin, 'admin')->post(route('admin.results.store', $round2), ['result' => 'verde'])->assertRedirect();

    expect($stream->fresh()->status)->toBe(StreamStatus::EnVivo)
        ->and($stream->rounds()->count())->toBe(2)
        ->and($round2->fresh()->status)->toBe(StreamRoundStatus::Finalizada)
        ->and((float) $b->wallet->fresh()->available_balance)->toBe(1180.0);
});

it('finishes a stream only when there is no active round', function () {
    [$stream] = matchedStream();
    $round = $stream->currentRoundModel();

    $this->actingAs($this->admin, 'admin')->post(route('admin.streams.finish', $stream))->assertSessionHasErrors('status');

    $this->actingAs($this->admin, 'admin')->post(route('admin.results.store', $round), ['result' => 'rojo'])->assertRedirect();
    $this->actingAs($this->admin, 'admin')->post(route('admin.streams.finish', $stream))->assertRedirect();

    expect($stream->fresh()->status)->toBe(StreamStatus::Finalizada);
});

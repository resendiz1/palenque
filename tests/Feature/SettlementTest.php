<?php

use App\Enums\BetSide;
use App\Enums\BetStatus;
use App\Enums\StreamResult;
use App\Models\Stream;
use App\Services\BetService;
use App\Services\SettlementService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('pays the winner double the stake minus commission and removes the loser stake', function () {
    $stream = Stream::factory()->live()->create(['commission_rate' => 10]);

    $winner = makeUserWithWallet(1000);
    $loser = makeUserWithWallet(1000);

    $bets = app(BetService::class);
    $bets->createOffer($winner, $stream, BetSide::Rojo, 500);
    $losing = $bets->createOffer($loser, $stream, BetSide::Verde, 500);

    app(SettlementService::class)->settle($stream, StreamResult::Rojo);

    $winning = $stream->bets()->where('user_id', $winner->id)->firstOrFail();

    expect($winning->status)->toBe(BetStatus::Ganada)
        ->and((float) $winning->payout)->toBe(950.0)
        ->and($losing->fresh()->status)->toBe(BetStatus::Perdida)
        ->and((float) $winner->wallet->fresh()->held_balance)->toBe(0.0)
        ->and((float) $winner->wallet->fresh()->available_balance)->toBe(1450.0)
        ->and((float) $loser->wallet->fresh()->held_balance)->toBe(0.0)
        ->and((float) $loser->wallet->fresh()->available_balance)->toBe(500.0);

    expect($stream->fresh()->status->value)->toBe('finalizada')
        ->and($stream->fresh()->result)->toBe(StreamResult::Rojo);
});

it('refunds both sides when the result is a draw', function () {
    $stream = Stream::factory()->live()->create();

    $a = makeUserWithWallet(1000);
    $b = makeUserWithWallet(1000);

    $bets = app(BetService::class);
    $bets->createOffer($a, $stream, BetSide::Rojo, 500);
    $bets->createOffer($b, $stream, BetSide::Verde, 500);

    app(SettlementService::class)->settle($stream, StreamResult::Empate);

    expect((float) $a->wallet->fresh()->available_balance)->toBe(1000.0)
        ->and((float) $a->wallet->fresh()->held_balance)->toBe(0.0)
        ->and((float) $b->wallet->fresh()->available_balance)->toBe(1000.0)
        ->and((float) $b->wallet->fresh()->held_balance)->toBe(0.0);

    expect($stream->bets()->where('status', BetStatus::Reembolsada)->count())->toBe(2);
});

it('refunds unmatched pending offers when the stream is settled', function () {
    $stream = Stream::factory()->live()->create();
    $user = makeUserWithWallet(1000);

    app(BetService::class)->createOffer($user, $stream, BetSide::Verde, 200);

    app(SettlementService::class)->settle($stream, StreamResult::Rojo);

    $bet = $stream->bets()->firstOrFail();

    expect($bet->status)->toBe(BetStatus::Reembolsada)
        ->and((float) $user->wallet->fresh()->available_balance)->toBe(1000.0)
        ->and((float) $user->wallet->fresh()->held_balance)->toBe(0.0);
});

<?php

use App\Enums\BetSide;
use App\Enums\BetStatus;
use App\Models\Stream;
use App\Services\BetService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

it('auto-matches an offer with an opposite side of the same amount', function () {
    $stream = Stream::factory()->live()->create();
    $rojo = makeUserWithWallet();
    $verde = makeUserWithWallet();

    $service = app(BetService::class);

    $first = $service->createOffer($rojo, $stream, BetSide::Rojo, 500);
    expect($first->status)->toBe(BetStatus::Pendiente);

    $second = $service->createOffer($verde, $stream, BetSide::Verde, 500);

    expect($second->status)->toBe(BetStatus::Emparejada)
        ->and($first->fresh()->status)->toBe(BetStatus::Emparejada)
        ->and($first->fresh()->matched_bet_id)->toBe($second->id)
        ->and($second->matched_bet_id)->toBe($first->id)
        ->and((float) $rojo->wallet->fresh()->held_balance)->toBe(500.0)
        ->and((float) $rojo->wallet->fresh()->available_balance)->toBe(500.0);
});

it('lets a user cover a pending offer from another user', function () {
    $stream = Stream::factory()->live()->create();
    $owner = makeUserWithWallet();
    $coverer = makeUserWithWallet();

    $service = app(BetService::class);

    $offer = $service->createOffer($owner, $stream, BetSide::Rojo, 200);
    $cover = $service->cover($coverer, $offer);

    expect($cover->status)->toBe(BetStatus::Emparejada)
        ->and($cover->side)->toBe(BetSide::Verde)
        ->and((float) $cover->amount)->toBe(200.0)
        ->and($offer->fresh()->status)->toBe(BetStatus::Emparejada)
        ->and((float) $coverer->wallet->fresh()->held_balance)->toBe(200.0);
});

it('releases held balance when a pending offer is cancelled', function () {
    $stream = Stream::factory()->live()->create();
    $user = makeUserWithWallet(1000);

    $service = app(BetService::class);
    $offer = $service->createOffer($user, $stream, BetSide::Verde, 500);

    expect((float) $user->wallet->fresh()->held_balance)->toBe(500.0);

    $service->cancel($user, $offer);

    expect($offer->fresh()->status)->toBe(BetStatus::Cancelada)
        ->and((float) $user->wallet->fresh()->held_balance)->toBe(0.0)
        ->and((float) $user->wallet->fresh()->available_balance)->toBe(1000.0);
});

it('does not allow covering your own offer', function () {
    $stream = Stream::factory()->live()->create();
    $user = makeUserWithWallet();

    $service = app(BetService::class);
    $offer = $service->createOffer($user, $stream, BetSide::Rojo, 100);

    expect(fn () => $service->cover($user, $offer))->toThrow(ValidationException::class);
});

it('rejects offers that are not a configured denomination', function () {
    $stream = Stream::factory()->live()->create();
    $user = makeUserWithWallet();

    expect(fn () => app(BetService::class)->createOffer($user, $stream, BetSide::Rojo, 750))
        ->toThrow(ValidationException::class);
});

it('accepts classic offers built from summed chip denominations', function () {
    $stream = Stream::factory()->live()->create();
    $user = makeUserWithWallet();

    $offer = app(BetService::class)->createOffer($user, $stream, BetSide::Rojo, 300);

    expect((float) $offer->amount)->toBe(300.0)
        ->and((float) $user->wallet->fresh()->held_balance)->toBe(300.0);
});

it('rejects offers on a stream that is not live', function () {
    $stream = Stream::factory()->create();
    $user = makeUserWithWallet();

    expect(fn () => app(BetService::class)->createOffer($user, $stream, BetSide::Rojo, 500))
        ->toThrow(ValidationException::class);
});

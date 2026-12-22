<?php

use App\Enums\BetSide;
use App\Enums\BetStatus;
use App\Enums\MovementStatus;
use App\Enums\MovementType;
use App\Enums\StreamResult;
use App\Enums\StreamRoundStatus;
use App\Enums\StreamStatus;
use App\Models\Admin;
use App\Models\Movement;
use App\Models\PlatformWallet;
use App\Models\Stream;
use App\Services\BetService;
use App\Services\MovementService;
use App\Services\SettlementService;
use App\Services\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function closeStreamOffers(Stream $stream): void
{
    $round = $stream->currentRoundModel() ?? $stream->rounds()->create([
        'number' => 1,
        'status' => StreamRoundStatus::ApuestasAbiertas,
        'opened_at' => now(),
    ]);
    $round->update(['status' => StreamRoundStatus::ConfirmandoGanador, 'closed_at' => now()]);
}

it('declares the winner and pays the prize immediately', function () {
    $stream = Stream::factory()->live()->create(['commission_rate' => 10]);

    $winner = makeUserWithWallet(1000);
    $loser = makeUserWithWallet(1000);

    $bets = app(BetService::class);
    $bets->createOffer($winner, $stream, BetSide::Rojo, 500);
    $losing = $bets->createOffer($loser, $stream, BetSide::Verde, 500);

    closeStreamOffers($stream);

    app(SettlementService::class)->confirm($stream->fresh()->currentRoundModel(), StreamResult::Rojo);

    $winning = $stream->bets()->where('user_id', $winner->id)->firstOrFail();
    $prize = Movement::query()
        ->where('user_id', $winner->id)
        ->where('type', MovementType::Premio)
        ->sole();

    expect($winning->status)->toBe(BetStatus::Ganada)
        ->and((float) $winning->payout)->toBe(950.0)
        ->and($losing->fresh()->status)->toBe(BetStatus::Perdida)
        ->and($prize->status)->toBe(MovementStatus::Acreditado)
        ->and((float) $prize->amount)->toBe(950.0)
        ->and((float) $prize->metadata['stake'])->toBe(500.0)
        ->and((float) $prize->metadata['commission'])->toBe(50.0)
        ->and($prize->metadata['result'])->toBe('rojo');

    expect((float) $winner->wallet->fresh()->held_balance)->toBe(0.0)
        ->and((float) $winner->wallet->fresh()->available_balance)->toBe(1450.0)
        ->and((float) $loser->wallet->fresh()->held_balance)->toBe(0.0)
        ->and((float) $loser->wallet->fresh()->available_balance)->toBe(500.0)
        ->and((float) PlatformWallet::query()->sole()->available_balance)->toBe(50.0);

    expect($stream->fresh()->status)->toBe(StreamStatus::EnVivo)
        ->and($stream->fresh()->currentRoundModel()?->status)->toBe(StreamRoundStatus::Finalizada)
        ->and($stream->fresh()->currentRoundModel()?->result)->toBe(StreamResult::Rojo);
});

it('credits the prize immediately on confirmation', function () {
    $stream = Stream::factory()->live()->create(['commission_rate' => 10]);
    $winner = makeUserWithWallet(1000);
    $loser = makeUserWithWallet(1000);

    $bets = app(BetService::class);
    $bets->createOffer($winner, $stream, BetSide::Rojo, 500);
    $bets->createOffer($loser, $stream, BetSide::Verde, 500);

    closeStreamOffers($stream);
    app(SettlementService::class)->confirm($stream->fresh()->currentRoundModel(), StreamResult::Rojo);

    $prize = Movement::query()->where('type', MovementType::Premio)->sole();

    expect($prize->fresh()->status)->toBe(MovementStatus::Acreditado)
        ->and((float) $winner->wallet->fresh()->available_balance)->toBe(1450.0)
        ->and((float) $winner->wallet->fresh()->held_balance)->toBe(0.0);
});

it('keeps reject support for legacy pending prizes', function () {
    $winner = makeUserWithWallet(1000);
    $admin = Admin::factory()->create();

    $prize = Movement::query()->create([
        'user_id' => $winner->id,
        'type' => MovementType::Premio,
        'amount' => 950.00,
        'method' => 'Saldo',
        'status' => MovementStatus::Pendiente,
        'reference' => 'Premio legado',
        'metadata' => ['stake' => 500.0],
    ]);

    app(WalletService::class)->reserve($winner, 500);

    app(MovementService::class)->reject($prize, $admin);

    expect($prize->fresh()->status)->toBe(MovementStatus::Rechazado)
        ->and((float) $winner->wallet->fresh()->available_balance)->toBe(1000.0)
        ->and((float) $winner->wallet->fresh()->held_balance)->toBe(0.0);
});

it('previews winners, commission and payouts without persisting changes', function () {
    $stream = Stream::factory()->live()->create(['commission_rate' => 10]);
    $a = makeUserWithWallet(1000);
    $b = makeUserWithWallet(1000);

    $bets = app(BetService::class);
    $bets->createOffer($a, $stream, BetSide::Rojo, 500);
    $bets->createOffer($b, $stream, BetSide::Verde, 500);

    closeStreamOffers($stream);

    $plan = app(SettlementService::class)->preview($stream->fresh()->currentRoundModel(), StreamResult::Rojo);

    expect($plan['totals']['stake'])->toBe(500.0)
        ->and($plan['totals']['commission'])->toBe(50.0)
        ->and($plan['totals']['payout'])->toBe(950.0)
        ->and(collect($plan['entries'])->where('outcome', 'win'))->toHaveCount(1)
        ->and(collect($plan['entries'])->where('outcome', 'loss'))->toHaveCount(1)
        ->and(Movement::query()->where('type', MovementType::Premio)->count())->toBe(0)
        ->and($stream->fresh()->currentRoundModel()?->status)->toBe(StreamRoundStatus::ConfirmandoGanador)
        ->and($stream->bets()->where('status', BetStatus::Emparejada)->count())->toBe(2);
});

it('charges a 5 percent commission split across both sides on a draw', function () {
    $stream = Stream::factory()->live()->create(['commission_rate' => 10]);

    $a = makeUserWithWallet(1000);
    $b = makeUserWithWallet(1000);

    $bets = app(BetService::class);
    $bets->createOffer($a, $stream, BetSide::Rojo, 500);
    $bets->createOffer($b, $stream, BetSide::Verde, 500);

    closeStreamOffers($stream);

    app(SettlementService::class)->confirm($stream->fresh()->currentRoundModel(), StreamResult::Empate);

    expect((float) $a->wallet->fresh()->available_balance)->toBe(987.5)
        ->and((float) $a->wallet->fresh()->held_balance)->toBe(0.0)
        ->and((float) $b->wallet->fresh()->available_balance)->toBe(987.5)
        ->and((float) $b->wallet->fresh()->held_balance)->toBe(0.0);

    $refund = Movement::query()
        ->where('user_id', $a->id)
        ->where('type', MovementType::Reembolso)
        ->latest('id')
        ->firstOrFail();

    expect($stream->bets()->where('status', BetStatus::Reembolsada)->count())->toBe(2)
        ->and(Movement::query()->where('type', MovementType::Premio)->count())->toBe(0)
        ->and((float) $refund->amount)->toBe(487.5)
        ->and((float) $refund->metadata['commission'])->toBe(12.5)
        ->and($refund->metadata['result'])->toBe('empate')
        ->and((float) PlatformWallet::query()->sole()->available_balance)->toBe(25.0);
});

it('previews the draw commission and net refunds', function () {
    $stream = Stream::factory()->live()->create(['commission_rate' => 10]);
    $a = makeUserWithWallet(1000);
    $b = makeUserWithWallet(1000);

    $bets = app(BetService::class);
    $bets->createOffer($a, $stream, BetSide::Rojo, 500);
    $bets->createOffer($b, $stream, BetSide::Verde, 500);

    closeStreamOffers($stream);

    $plan = app(SettlementService::class)->preview($stream->fresh()->currentRoundModel(), StreamResult::Empate);

    expect($plan['totals']['commission'])->toBe(0.0)
        ->and($plan['totals']['refund_commission'])->toBe(25.0)
        ->and($plan['totals']['refunded'])->toBe(975.0)
        ->and(collect($plan['entries'])->where('outcome', 'refund'))->toHaveCount(2);
});

it('refunds both sides without commission when the stream falls', function () {
    $stream = Stream::factory()->live()->create();

    $a = makeUserWithWallet(1000);
    $b = makeUserWithWallet(1000);

    $bets = app(BetService::class);
    $bets->createOffer($a, $stream, BetSide::Rojo, 500);
    $bets->createOffer($b, $stream, BetSide::Verde, 500);

    closeStreamOffers($stream);

    app(SettlementService::class)->confirm($stream->fresh()->currentRoundModel(), StreamResult::Caida);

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

    closeStreamOffers($stream);

    app(SettlementService::class)->confirm($stream->fresh()->currentRoundModel(), StreamResult::Rojo);

    $bet = $stream->bets()->firstOrFail();

    expect($bet->status)->toBe(BetStatus::Reembolsada)
        ->and((float) $user->wallet->fresh()->available_balance)->toBe(1000.0)
        ->and((float) $user->wallet->fresh()->held_balance)->toBe(0.0);
});

it('allows confirming the winner while bets are still open', function () {
    $stream = Stream::factory()->live()->create();
    $user = makeUserWithWallet(1000);
    app(BetService::class)->createOffer($user, $stream, BetSide::Verde, 200);

    app(SettlementService::class)->confirm($stream->fresh()->currentRoundModel(), StreamResult::Rojo);

    expect($stream->fresh()->status)->toBe(StreamStatus::EnVivo)
        ->and($stream->fresh()->currentRoundModel()?->status)->toBe(StreamRoundStatus::Finalizada)
        ->and((float) $user->wallet->fresh()->available_balance)->toBe(1000.0);
});

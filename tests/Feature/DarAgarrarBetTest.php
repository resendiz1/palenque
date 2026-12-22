<?php

use App\Enums\BetModality;
use App\Enums\BetSide;
use App\Enums\BetStatus;
use App\Enums\MovementStatus;
use App\Enums\MovementType;
use App\Enums\StreamResult;
use App\Enums\StreamRoundStatus;
use App\Models\Bet;
use App\Models\Movement;
use App\Models\PlatformWallet;
use App\Models\Stream;
use App\Services\BetService;
use App\Services\SettlementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

function closeOffers(Stream $stream): void
{
    $round = $stream->currentRoundModel() ?? $stream->rounds()->create([
        'number' => 1,
        'status' => StreamRoundStatus::ApuestasAbiertas,
        'opened_at' => now(),
    ]);
    $round->update(['status' => StreamRoundStatus::ConfirmandoGanador, 'closed_at' => now()]);
}

it('auto-matches complementary dar and agarrar offers with same terms', function () {
    $stream = Stream::factory()->live()->create();
    $dar = makeUserWithWallet(1000);
    $agarra = makeUserWithWallet(1000);

    $service = app(BetService::class);

    $first = $service->createOffer($dar, $stream, BetSide::Rojo, 500, BetModality::Dar, 80);
    expect($first->status)->toBe(BetStatus::Pendiente);

    $second = $service->createOffer($agarra, $stream, BetSide::Verde, 500, BetModality::Agarra, 80);

    expect($second->status)->toBe(BetStatus::Emparejada)
        ->and($first->fresh()->status)->toBe(BetStatus::Emparejada)
        ->and($first->fresh()->matched_bet_id)->toBe($second->id)
        ->and($second->modality)->toBe(BetModality::Agarra)
        ->and($second->percentage)->toBe(80);
});

it('does not match when percentage differs', function () {
    $stream = Stream::factory()->live()->create();
    $dar = makeUserWithWallet(1000);
    $agarra = makeUserWithWallet(1000);
    $service = app(BetService::class);

    $service->createOffer($dar, $stream, BetSide::Rojo, 500, BetModality::Dar, 80);
    $second = $service->createOffer($agarra, $stream, BetSide::Verde, 500, BetModality::Agarra, 70);

    expect($second->status)->toBe(BetStatus::Pendiente);
});

it('validates percentage range and amount', function () {
    $stream = Stream::factory()->live()->create();
    $user = makeUserWithWallet(1000);
    $service = app(BetService::class);

    expect(fn () => $service->createOffer($user, $stream, BetSide::Rojo, 500, BetModality::Dar, 59))
        ->toThrow(ValidationException::class);
    expect(fn () => $service->createOffer($user, $stream, BetSide::Rojo, 500, BetModality::Dar, 91))
        ->toThrow(ValidationException::class);
    expect(fn () => $service->createOffer($user, $stream, BetSide::Rojo, 0, BetModality::Dar, 80))
        ->toThrow(ValidationException::class);
});

it('settles dar win and agarrar loss with exact formulas', function () {
    $stream = Stream::factory()->live()->create(['commission_rate' => 10]);
    $winner = makeUserWithWallet(1000);
    $loser = makeUserWithWallet(1000);
    $service = app(BetService::class);

    $winBet = $service->createOffer($winner, $stream, BetSide::Rojo, 500, BetModality::Dar, 80);
    $loseBet = $service->createOffer($loser, $stream, BetSide::Verde, 500, BetModality::Agarra, 80);

    closeOffers($stream);
    app(SettlementService::class)->confirm($stream->fresh()->currentRoundModel(), StreamResult::Rojo);

    $prize = Movement::query()->where('type', MovementType::Premio)->where('user_id', $winner->id)->sole();
    $refund = Movement::query()->where('type', MovementType::Reembolso)->where('user_id', $loser->id)->latest('id')->first();

    expect((float) $winBet->fresh()->payout)->toBe(860.0)
        ->and($winBet->fresh()->status)->toBe(BetStatus::Ganada)
        ->and($loseBet->fresh()->status)->toBe(BetStatus::Perdida)
        ->and((float) $prize->amount)->toBe(860.0)
        ->and((float) $prize->metadata['commission'])->toBe(40.0)
        ->and((float) $prize->metadata['gain'])->toBe(360.0)
        ->and($prize->status)->toBe(MovementStatus::Acreditado)
        ->and((float) $refund->amount)->toBe(100.0)
        ->and((float) $winner->wallet->fresh()->available_balance)->toBe(1360.0)
        ->and((float) $winner->wallet->fresh()->held_balance)->toBe(0.0)
        ->and((float) $loser->wallet->fresh()->available_balance)->toBe(600.0)
        ->and((float) $loser->wallet->fresh()->held_balance)->toBe(0.0)
        ->and((float) PlatformWallet::query()->sole()->available_balance)->toBe(40.0);
});

it('settles agarrar win and dar loss with exact formulas', function () {
    $stream = Stream::factory()->live()->create(['commission_rate' => 10]);
    $winner = makeUserWithWallet(1000);
    $loser = makeUserWithWallet(1000);
    $service = app(BetService::class);

    $winBet = $service->createOffer($winner, $stream, BetSide::Rojo, 500, BetModality::Agarra, 80);
    $loseBet = $service->createOffer($loser, $stream, BetSide::Verde, 500, BetModality::Dar, 80);

    closeOffers($stream);
    app(SettlementService::class)->confirm($stream->fresh()->currentRoundModel(), StreamResult::Rojo);

    $prize = Movement::query()->where('type', MovementType::Premio)->where('user_id', $winner->id)->sole();

    expect((float) $winBet->fresh()->payout)->toBe(950.0)
        ->and($loseBet->fresh()->status)->toBe(BetStatus::Perdida)
        ->and((float) $prize->amount)->toBe(950.0)
        ->and((float) $prize->metadata['commission'])->toBe(50.0)
        ->and((float) $prize->metadata['gain'])->toBe(450.0)
        ->and((float) $winner->wallet->fresh()->available_balance)->toBe(1450.0)
        ->and((float) $winner->wallet->fresh()->held_balance)->toBe(0.0)
        ->and((float) $loser->wallet->fresh()->available_balance)->toBe(500.0)
        ->and((float) $loser->wallet->fresh()->held_balance)->toBe(0.0)
        ->and((float) PlatformWallet::query()->sole()->available_balance)->toBe(50.0);
});

it('credits agarrar prize immediately on confirmation', function () {
    $stream = Stream::factory()->live()->create(['commission_rate' => 10]);
    $winner = makeUserWithWallet(1000);
    $loser = makeUserWithWallet(1000);
    $service = app(BetService::class);

    $service->createOffer($winner, $stream, BetSide::Rojo, 500, BetModality::Agarra, 80);
    $service->createOffer($loser, $stream, BetSide::Verde, 500, BetModality::Dar, 80);

    closeOffers($stream);
    app(SettlementService::class)->confirm($stream->fresh()->currentRoundModel(), StreamResult::Rojo);

    $prize = Movement::query()->where('type', MovementType::Premio)->sole();

    expect($prize->fresh()->status)->toBe(MovementStatus::Acreditado)
        ->and((float) $winner->wallet->fresh()->available_balance)->toBe(1450.0)
        ->and((float) $winner->wallet->fresh()->held_balance)->toBe(0.0)
        ->and((float) PlatformWallet::query()->sole()->available_balance)->toBe(50.0);
});

it('stores modality and percentage through controller', function () {
    $stream = Stream::factory()->live()->create();
    $user = makeUserWithWallet(1000);

    $response = $this->actingAs($user)->post(route('bets.store', $stream), [
        'side' => 'rojo',
        'modality' => 'dar',
        'percentage' => 80,
        'amount' => 500,
    ]);

    $response->assertRedirect(route('streams.show', $stream));

    $bet = Bet::query()->sole();
    expect($bet->modality)->toBe(BetModality::Dar)
        ->and($bet->percentage)->toBe(80)
        ->and((float) $bet->amount)->toBe(500.0);
});

it('allows classic bets without modality through controller', function () {
    $stream = Stream::factory()->live()->create();
    $user = makeUserWithWallet(1000);

    $response = $this->actingAs($user)->post(route('bets.store', $stream), [
        'side' => 'rojo',
        'modality' => '',
        'percentage' => '',
        'amount' => 500,
    ]);

    $response->assertRedirect(route('streams.show', $stream));

    $bet = Bet::query()->sole();
    expect($bet->modality)->toBeNull()
        ->and($bet->percentage)->toBeNull()
        ->and((float) $bet->amount)->toBe(500.0);
});

it('rejects invalid controller percentage', function () {
    $stream = Stream::factory()->live()->create();
    $user = makeUserWithWallet(1000);

    $response = $this->from(route('streams.show', $stream))->actingAs($user)->post(route('bets.store', $stream), [
        'side' => 'rojo',
        'modality' => 'dar',
        'percentage' => 95,
        'amount' => 500,
    ]);

    $response->assertRedirect(route('streams.show', $stream));
    $response->assertSessionHasErrors(['percentage']);
    expect(Bet::query()->count())->toBe(0);
});

it('rejects percentage without modality', function () {
    $stream = Stream::factory()->live()->create();
    $user = makeUserWithWallet(1000);

    $response = $this->from(route('streams.show', $stream))->actingAs($user)->post(route('bets.store', $stream), [
        'side' => 'rojo',
        'modality' => '',
        'percentage' => 80,
        'amount' => 500,
    ]);

    $response->assertRedirect(route('streams.show', $stream));
    $response->assertSessionHasErrors(['percentage']);
    expect(Bet::query()->count())->toBe(0);
});

it('shows percentage options in steps of 10', function () {
    $stream = Stream::factory()->live()->create();
    $user = makeUserWithWallet(1000);

    $response = $this->actingAs($user)->get(route('streams.show', $stream));

    $response->assertOk()
        ->assertSee('value="60"', false)
        ->assertSee('value="70"', false)
        ->assertSee('value="80"', false)
        ->assertSee('value="90"', false)
        ->assertDontSee('value="61"', false)
        ->assertDontSee('value="89"', false);
});

it('charges side commission on dar/agarrar draw and refunds net stake', function () {
    $stream = Stream::factory()->live()->create(['commission_rate' => 10]);
    $dar = makeUserWithWallet(1000);
    $agarra = makeUserWithWallet(1000);
    $service = app(BetService::class);

    $service->createOffer($dar, $stream, BetSide::Rojo, 500, BetModality::Dar, 80);
    $service->createOffer($agarra, $stream, BetSide::Verde, 500, BetModality::Agarra, 80);

    closeOffers($stream);
    app(SettlementService::class)->confirm($stream->fresh()->currentRoundModel(), StreamResult::Empate);

    $darRefund = Movement::query()->where('type', MovementType::Reembolso)->where('user_id', $dar->id)->latest('id')->firstOrFail();
    $agarraRefund = Movement::query()->where('type', MovementType::Reembolso)->where('user_id', $agarra->id)->latest('id')->firstOrFail();

    expect((float) $dar->wallet->fresh()->available_balance)->toBe(987.5)
        ->and((float) $agarra->wallet->fresh()->available_balance)->toBe(987.5)
        ->and((float) $darRefund->amount)->toBe(487.5)
        ->and((float) $darRefund->metadata['commission'])->toBe(12.5)
        ->and((float) $agarraRefund->amount)->toBe(487.5)
        ->and((float) $agarraRefund->metadata['commission'])->toBe(12.5)
        ->and((float) PlatformWallet::query()->sole()->available_balance)->toBe(25.0);
});

it('refunds dar/agarrar in full when the stream falls', function () {
    $stream = Stream::factory()->live()->create(['commission_rate' => 10]);
    $dar = makeUserWithWallet(1000);
    $agarra = makeUserWithWallet(1000);
    $service = app(BetService::class);

    $service->createOffer($dar, $stream, BetSide::Rojo, 500, BetModality::Dar, 80);
    $service->createOffer($agarra, $stream, BetSide::Verde, 500, BetModality::Agarra, 80);

    closeOffers($stream);
    app(SettlementService::class)->confirm($stream->fresh()->currentRoundModel(), StreamResult::Caida);

    expect((float) $dar->wallet->fresh()->available_balance)->toBe(1000.0)
        ->and((float) $dar->wallet->fresh()->held_balance)->toBe(0.0)
        ->and((float) $agarra->wallet->fresh()->available_balance)->toBe(1000.0)
        ->and((float) $agarra->wallet->fresh()->held_balance)->toBe(0.0)
        ->and(Movement::query()->where('type', MovementType::Premio)->count())->toBe(0)
        ->and((float) (PlatformWallet::query()->first()?->available_balance ?? 0))->toBe(0.0);
});

it('previews dar/agarrar commissions and net payouts', function () {
    $stream = Stream::factory()->live()->create(['commission_rate' => 10]);
    $dar = makeUserWithWallet(1000);
    $agarra = makeUserWithWallet(1000);
    $service = app(BetService::class);

    $service->createOffer($dar, $stream, BetSide::Rojo, 500, BetModality::Dar, 80);
    $service->createOffer($agarra, $stream, BetSide::Verde, 500, BetModality::Agarra, 80);

    closeOffers($stream);

    $plan = app(SettlementService::class)->preview($stream->fresh()->currentRoundModel(), StreamResult::Rojo);
    $win = collect($plan['entries'])->firstWhere('outcome', 'win');

    expect((float) $win['commission'])->toBe(40.0)
        ->and((float) $win['payout'])->toBe(860.0)
        ->and($plan['totals']['commission'])->toBe(40.0)
        ->and($plan['totals']['payout'])->toBe(860.0);
});

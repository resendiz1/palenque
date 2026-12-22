<?php

use App\Enums\BetStatus;
use App\Enums\MovementStatus;
use App\Enums\MovementType;
use App\Models\Admin;
use App\Models\Bet;
use App\Models\Movement;
use App\Models\Stream;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = Admin::factory()->create();
    $this->participant = makeUserWithWallet(100);
});

it('shows registered and participating user metrics', function () {
    makeUserWithWallet(1000);
    $liveActive = makeUserWithWallet(1000);
    $confirmingActive = makeUserWithWallet(1000);
    $finishedOnly = makeUserWithWallet(1000);

    $live = Stream::factory()->live()->create();
    $confirming = Stream::factory()->confirming()->create();
    $finished = Stream::factory()->finished()->create();

    Bet::factory()->create([
        'user_id' => $liveActive->id,
        'stream_id' => $live->id,
        'status' => BetStatus::Emparejada,
    ]);

    Bet::factory()->create([
        'user_id' => $confirmingActive->id,
        'stream_id' => $confirming->id,
        'status' => BetStatus::Pendiente,
    ]);

    Bet::factory()->create([
        'user_id' => $finishedOnly->id,
        'stream_id' => $finished->id,
        'status' => BetStatus::Ganada,
    ]);

    $this->actingAs($this->admin, 'admin')
        ->get(route('admin.users.index'))
        ->assertOk()
        ->assertViewHas('stats', fn ($stats) => $stats['total_users'] === 5 && $stats['participating_users'] === 2)
        ->assertSee('Usuarios registrados')
        ->assertSee('Participando en transmisiones');
});

it('keeps the user metrics independent from table filters', function () {
    $active = makeUserWithWallet(1000);
    $stream = Stream::factory()->live()->create();

    Bet::factory()->create([
        'user_id' => $active->id,
        'stream_id' => $stream->id,
        'status' => BetStatus::Emparejada,
    ]);

    $this->actingAs($this->admin, 'admin')
        ->get(route('admin.users.index', ['verification' => 'verificado']))
        ->assertOk()
        ->assertViewHas('stats', fn ($stats) => $stats['total_users'] === 2 && $stats['participating_users'] === 1);
});

it('renders the users index and detail for administrators', function () {
    $this->actingAs($this->admin, 'admin')
        ->get(route('admin.users.index'))
        ->assertOk()
        ->assertSee($this->participant->email);

    $this->actingAs($this->admin, 'admin')
        ->get(route('admin.users.show', $this->participant))
        ->assertOk()
        ->assertSee($this->participant->displayName());
});

it('blocks participants from user management', function () {
    $this->actingAs($this->participant)
        ->get(route('admin.users.index'))
        ->assertRedirect(route('admin.login'));

    $this->actingAs($this->participant)
        ->post(route('admin.users.adjust', $this->participant), ['amount' => 50, 'concept' => 'Prueba'])
        ->assertRedirect(route('admin.login'));

    $this->actingAs($this->participant)
        ->get(route('admin.users.bets', $this->participant))
        ->assertRedirect(route('admin.login'));

    $this->actingAs($this->participant)
        ->get(route('admin.users.movements', $this->participant))
        ->assertRedirect(route('admin.login'));
});

it('shows held balances and every stream the user has bet on', function () {
    $user = makeUserWithWallet(1000, 500);

    $live = Stream::factory()->live()->create(['code' => 'EN-VIVO-01', 'title' => 'Pelea en vivo']);
    $finished = Stream::factory()->finished()->create(['code' => 'FINAL-02', 'title' => 'Pelea pasada']);

    Bet::factory()->create([
        'user_id' => $user->id,
        'stream_id' => $live->id,
        'amount' => 250,
        'status' => BetStatus::Emparejada,
    ]);

    Bet::factory()->create([
        'user_id' => $user->id,
        'stream_id' => $finished->id,
        'amount' => 250,
        'status' => BetStatus::Ganada,
    ]);

    $this->actingAs($this->admin, 'admin')
        ->get(route('admin.users.index'))
        ->assertOk()
        ->assertSee('Total retenido')
        ->assertSee('500.00')
        ->assertSee('EN-VIVO-01')
        ->assertSee('FINAL-02')
        ->assertSee('user-history-dialog')
        ->assertSee('data-history-url');
});

it('returns the complete bet history for a user', function () {
    $stream = Stream::factory()->live()->create(['code' => 'HIST-BET-01']);

    Bet::factory()->create([
        'user_id' => $this->participant->id,
        'stream_id' => $stream->id,
        'amount' => 250,
        'status' => BetStatus::Pendiente,
    ]);

    $this->actingAs($this->admin, 'admin')
        ->get(route('admin.users.bets', $this->participant))
        ->assertOk()
        ->assertSee('HIST-BET-01')
        ->assertSee('250 fichas')
        ->assertSee('Pendiente');
});

it('returns only balance movements in the money history', function () {
    foreach ([
        ['type' => MovementType::Deposito, 'reference' => 'REF-DEPOSITO'],
        ['type' => MovementType::Retiro, 'reference' => 'REF-RETIRO'],
        ['type' => MovementType::Ajuste, 'reference' => 'REF-AJUSTE'],
        ['type' => MovementType::Reembolso, 'reference' => 'REF-REEMBOLSO'],
        ['type' => MovementType::Apuesta, 'reference' => 'REF-APUESTA'],
        ['type' => MovementType::Premio, 'reference' => 'REF-PREMIO'],
    ] as $attributes) {
        Movement::factory()->create([
            'user_id' => $this->participant->id,
            'amount' => 100,
            ...$attributes,
        ]);
    }

    $this->actingAs($this->admin, 'admin')
        ->get(route('admin.users.movements', $this->participant))
        ->assertOk()
        ->assertSee('REF-DEPOSITO')
        ->assertSee('REF-RETIRO')
        ->assertSee('REF-AJUSTE')
        ->assertSee('REF-REEMBOLSO')
        ->assertDontSee('REF-APUESTA')
        ->assertDontSee('REF-PREMIO');
});

it('paginates the history inside the modal partial', function () {
    foreach (range(1, 16) as $index) {
        Movement::factory()->create([
            'user_id' => $this->participant->id,
            'type' => MovementType::Deposito,
            'amount' => 100,
            'reference' => 'MOV-'.str_pad((string) $index, 2, '0', STR_PAD_LEFT),
            'created_at' => now()->subMinutes(30 - $index),
        ]);
    }

    $this->actingAs($this->admin, 'admin')
        ->get(route('admin.users.movements', $this->participant))
        ->assertOk()
        ->assertSee('data-history-page')
        ->assertDontSee('MOV-01');

    $this->actingAs($this->admin, 'admin')
        ->get(route('admin.users.movements', ['user' => $this->participant, 'page' => 2]))
        ->assertOk()
        ->assertSee('MOV-01');
});

it('verifies email, phone and identity', function () {
    $this->actingAs($this->admin, 'admin');

    $this->post(route('admin.users.verify', [$this->participant, 'email']))->assertRedirect();
    $this->post(route('admin.users.verify', [$this->participant, 'phone']))->assertRedirect();
    $this->post(route('admin.users.verify', [$this->participant, 'identity']))->assertRedirect();

    $participant = $this->participant->fresh();

    expect($participant->email_verified_at)->not->toBeNull()
        ->and($participant->phone_verified_at)->not->toBeNull()
        ->and($participant->identity_verified_at)->not->toBeNull();
});

it('credits the wallet when an administrator applies a positive adjustment', function () {
    $this->actingAs($this->admin, 'admin')
        ->post(route('admin.users.adjust', $this->participant), [
            'amount' => 50,
            'concept' => 'Bonificación',
        ])
        ->assertRedirect();

    expect((float) $this->participant->wallet->fresh()->available_balance)->toBe(150.0);

    $this->assertDatabaseHas('movements', [
        'user_id' => $this->participant->id,
        'type' => MovementType::Ajuste->value,
        'amount' => 50,
        'status' => MovementStatus::Acreditado->value,
        'reference' => 'Bonificación',
        'reviewed_by' => $this->admin->id,
    ]);

    expect(Movement::query()->where('user_id', $this->participant->id)->where('type', MovementType::Ajuste)->count())->toBe(1);
});

it('debits the wallet when an administrator applies a negative adjustment', function () {
    $this->actingAs($this->admin, 'admin')
        ->post(route('admin.users.adjust', $this->participant), [
            'amount' => -40,
            'concept' => 'Corrección',
        ])
        ->assertRedirect();

    expect((float) $this->participant->wallet->fresh()->available_balance)->toBe(60.0);

    $this->assertDatabaseHas('movements', [
        'user_id' => $this->participant->id,
        'type' => MovementType::Ajuste->value,
        'amount' => 40,
        'status' => MovementStatus::Aprobado->value,
        'reference' => 'Corrección',
        'reviewed_by' => $this->admin->id,
    ]);

    expect(Movement::query()->where('user_id', $this->participant->id)->where('type', MovementType::Ajuste)->count())->toBe(1);
    expect((float) Movement::query()->where('user_id', $this->participant->id)->where('type', MovementType::Ajuste)->sole()->balance_after)->toBe(60.0);
});

it('rejects zero amount adjustments', function () {
    $this->actingAs($this->admin, 'admin')
        ->post(route('admin.users.adjust', $this->participant), [
            'amount' => 0,
            'concept' => 'Sin cambio',
        ])
        ->assertSessionHasErrors('amount');

    expect((float) $this->participant->wallet->fresh()->available_balance)->toBe(100.0);
});

it('shows positive and negative adjustments with the correct sign in user history', function () {
    $this->actingAs($this->admin, 'admin')
        ->post(route('admin.users.adjust', $this->participant), [
            'amount' => 50,
            'concept' => 'Bonificación',
        ])
        ->assertRedirect();

    $this->actingAs($this->admin, 'admin')
        ->post(route('admin.users.adjust', $this->participant), [
            'amount' => -40,
            'concept' => 'Corrección',
        ])
        ->assertRedirect();

    $this->actingAs($this->admin, 'admin')
        ->get(route('admin.users.show', $this->participant))
        ->assertOk()
        ->assertSee('Bonificación')
        ->assertSee('Corrección')
        ->assertSee('+$50.00')
        ->assertSee('−$40.00')
        ->assertDontSee('−$50.00')
        ->assertDontSee('+$40.00');
});

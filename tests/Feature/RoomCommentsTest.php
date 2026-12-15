<?php

use App\Models\RoomComment;
use App\Models\Stream;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = makeUserWithWallet(1000);
    $this->stream = Stream::factory()->live()->create();
});

it('returns room comments as json for polling', function () {
    RoomComment::factory()->create([
        'stream_id' => $this->stream->id,
        'user_id' => $this->user->id,
        'body' => 'Vamos con el rojo.',
    ]);

    $response = $this->actingAs($this->user)
        ->getJson(route('comments.index', $this->stream))
        ->assertOk()
        ->assertJsonPath('count', 1);

    expect($response->json('html'))->toContain('Vamos con el rojo.');
});

it('stores a room comment via ajax without redirecting', function () {
    $response = $this->actingAs($this->user)
        ->postJson(route('comments.store', $this->stream), ['body' => 'Comentario en vivo.'])
        ->assertCreated()
        ->assertJsonPath('count', 1);

    expect($response->json('html'))->toContain('Comentario en vivo.');

    $this->assertDatabaseHas('room_comments', [
        'stream_id' => $this->stream->id,
        'user_id' => $this->user->id,
        'body' => 'Comentario en vivo.',
    ]);
});

it('rejects empty comments with a json validation error', function () {
    $this->actingAs($this->user)
        ->postJson(route('comments.store', $this->stream), ['body' => ''])
        ->assertStatus(422)
        ->assertJsonValidationErrors('body');

    $this->assertDatabaseCount('room_comments', 0);
});

it('redirects guests away from the polling endpoint', function () {
    $this->get(route('comments.index', $this->stream))
        ->assertRedirect(route('login'));
});

it('renders each stream card as a link to its room', function () {
    $this->actingAs($this->user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('class="match-card compact-match', false)
        ->assertSee('href="'.route('streams.show', $this->stream).'"', false);
});

<?php

use App\Enums\StreamPlatform;
use App\Models\Stream;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('autoplays the muted youtube embed when entering a room', function () {
    $participant = makeUserWithWallet();

    $stream = Stream::factory()->create([
        'platform' => StreamPlatform::YouTube,
        'embed_src' => 'https://www.youtube.com/embed/dQw4w9WgXcQ',
    ]);

    $this->actingAs($participant)
        ->get(route('streams.show', $stream))
        ->assertOk()
        ->assertSee('autoplay=1&amp;mute=1&amp;playsinline=1', false);
});

<?php

use App\Enums\StreamPlatform;
use App\Models\Admin;
use App\Models\Stream;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('creates a YouTube stream with an embed', function () {
    $admin = Admin::factory()->create();

    $this->actingAs($admin, 'admin')
        ->post(route('admin.streams.store'), [
            'code' => '#0200',
            'title' => 'YouTube Live',
            'status' => 'programada',
            'embed' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $stream = Stream::query()->sole();

    expect($stream->platform)->toBe(StreamPlatform::YouTube)
        ->and($stream->embed_src)->toBe('https://www.youtube.com/embed/dQw4w9WgXcQ')
        ->and($stream->source_href)->toBe('https://www.youtube.com/watch?v=dQw4w9WgXcQ')
        ->and($stream->created_by)->toBe($admin->id);
});

it('creates a Twitch stream with the request host as parent', function () {
    $admin = Admin::factory()->create();

    $this->actingAs($admin, 'admin')
        ->post(route('admin.streams.store'), [
            'code' => '#0201',
            'title' => 'Twitch Live',
            'status' => 'programada',
            'embed' => 'https://www.twitch.tv/esl_csgo',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $stream = Stream::query()->sole();

    expect($stream->platform)->toBe(StreamPlatform::Twitch)
        ->and($stream->embed_src)->toBe('https://player.twitch.tv/?channel=esl_csgo&parent=localhost')
        ->and($stream->source_href)->toBe('https://www.twitch.tv/esl_csgo');
});

it('updates a stream with a new platform embed', function () {
    $admin = Admin::factory()->create();
    $stream = Stream::factory()->create([
        'code' => '#0202',
        'title' => 'Transmisión anterior',
    ]);

    $this->actingAs($admin, 'admin')
        ->put(route('admin.streams.update', $stream), [
            'code' => '#0202',
            'title' => 'Transmisión actualizada',
            'status' => 'programada',
            'embed' => 'https://www.twitch.tv/esl_csgo',
        ])
        ->assertRedirect(route('admin.streams.index', ['stream' => $stream->id]))
        ->assertSessionHasNoErrors();

    $stream->refresh();

    expect($stream->platform)->toBe(StreamPlatform::Twitch)
        ->and($stream->embed_src)->toBe('https://player.twitch.tv/?channel=esl_csgo&parent=localhost')
        ->and($stream->source_href)->toBe('https://www.twitch.tv/esl_csgo');
});

it('rejects live URLs from platforms without an official embed', function (string $url, string $reason) {
    $admin = Admin::factory()->create();

    $this->actingAs($admin, 'admin')
        ->post(route('admin.streams.store'), [
            'code' => '#0203',
            'title' => 'Transmisión no soportada',
            'status' => 'programada',
            'embed' => $url,
        ])
        ->assertSessionHasErrors(['embed' => $reason]);

    $this->assertDatabaseCount('streams', 0);
})->with([
    'TikTok Live' => [
        'https://www.tiktok.com/@palenque/live',
        'TikTok Live no permite embed oficial. Usa Facebook, YouTube o Twitch.',
    ],
    'Instagram Live' => [
        'https://www.instagram.com/palenque/live',
        'Instagram Live no permite embed oficial. Usa Facebook, YouTube o Twitch.',
    ],
]);

it('returns resolved embed details from the preview endpoint', function () {
    $admin = Admin::factory()->create();

    $this->actingAs($admin, 'admin')
        ->postJson(route('admin.streams.preview'), [
            'embed' => 'https://youtu.be/dQw4w9WgXcQ',
        ])
        ->assertOk()
        ->assertJson([
            'ok' => true,
            'platform' => 'youtube',
            'platform_label' => 'YouTube',
            'embed_src' => 'https://www.youtube.com/embed/dQw4w9WgXcQ',
            'source_href' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
        ]);
});

it('uses the current request host for Twitch embeds', function () {
    $admin = Admin::factory()->create();
    $stream = Stream::factory()->live()->create([
        'platform' => StreamPlatform::Twitch,
        'embed_src' => 'https://player.twitch.tv/?channel=esl_csgo&parent=old.example',
        'source_href' => 'https://www.twitch.tv/esl_csgo',
    ]);

    $this->actingAs($admin, 'admin')
        ->get(route('streams.show', $stream))
        ->assertOk()
        ->assertSee('parent=localhost', false);
});

<?php

use App\Enums\StreamPlatform;
use App\Models\Admin;
use App\Models\Stream;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('creates a YouTube stream with an embed', function () {
    $admin = Admin::factory()->create();

    $this->actingAs($admin, 'admin')
        ->post(route('admin.streams.store'), [
            'code' => '#0200',
            'title' => 'YouTube Live',
            'left_color' => 'rojo',
            'right_color' => 'verde',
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
            'left_color' => 'rojo',
            'right_color' => 'verde',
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
            'left_color' => 'verde',
            'right_color' => 'rojo',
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
            'left_color' => 'rojo',
            'right_color' => 'verde',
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

it('returns panel json when creating a stream via ajax', function () {
    $admin = Admin::factory()->create();

    $response = $this->actingAs($admin, 'admin')
        ->postJson(route('admin.streams.store'), [
            'code' => '#0204',
            'title' => 'AJAX',
            'left_color' => 'rojo',
            'right_color' => 'verde',
            'status' => 'programada',
            'embed' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
        ]);

    $response->assertOk()
        ->assertJson(['ok' => true, 'message' => 'Transmisión creada correctamente.', 'icon' => 'stream', 'tone' => 'success'])
        ->assertJsonPath('stream_id', Stream::query()->sole()->id)
        ->assertJsonStructure(['panel', 'icon', 'tone', 'message', 'stream_id']);
});

it('rejects matching side colors', function () {
    $admin = Admin::factory()->create();

    $this->actingAs($admin, 'admin')
        ->post(route('admin.streams.store'), [
            'code' => '#0205',
            'title' => 'Colores iguales',
            'left_color' => 'rojo',
            'right_color' => 'rojo',
        ])
        ->assertSessionHasErrors(['right_color']);
});

it('keeps participant names when updating side colors', function () {
    $admin = Admin::factory()->create();
    $stream = Stream::factory()->create([
        'red_participant' => 'Ana',
        'green_participant' => 'Luis',
        'left_color' => 'rojo',
        'right_color' => 'verde',
    ]);

    $this->actingAs($admin, 'admin')
        ->put(route('admin.streams.update', $stream), [
            'code' => $stream->code,
            'title' => $stream->title,
            'left_color' => 'verde',
            'right_color' => 'rojo',
        ])
        ->assertRedirect(route('admin.streams.index', ['stream' => $stream->id]));

    $stream->refresh();

    expect($stream->red_participant)->toBe('Ana')
        ->and($stream->green_participant)->toBe('Luis')
        ->and($stream->leftColor()->value)->toBe('verde')
        ->and($stream->rightColor()->value)->toBe('rojo');
});

it('shows selected side colors in the room duel', function () {
    $user = User::factory()->create();
    $stream = Stream::factory()->create([
        'left_color' => 'verde',
        'right_color' => 'rojo',
        'red_participant' => 'Ana',
        'green_participant' => 'Luis',
    ]);

    $response = $this->actingAs($user)
        ->get(route('streams.show', $stream));

    $response->assertOk()
        ->assertSeeInOrder([
            'side-a side-verde',
            'Verde',
            'Luis',
            'side-b side-rojo',
            'Rojo',
            'Ana',
        ], false);
});

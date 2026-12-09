<?php

use App\Enums\StreamPlatform;
use App\Services\StreamEmbedResolver;

it('builds a Facebook embed from a live URL', function () {
    $result = (new StreamEmbedResolver)->resolve('https://www.facebook.com/video.php?v=123', 'example.test');

    expect($result['ok'])->toBeTrue()
        ->and($result['platform'])->toBe(StreamPlatform::Facebook)
        ->and($result['source_href'])->toBe('https://www.facebook.com/video.php?v=123')
        ->and($result['embed_src'])->toBe('https://www.facebook.com/plugins/video.php?href=https%3A%2F%2Fwww.facebook.com%2Fvideo.php%3Fv%3D123&show_text=false&width=800');
});

it('extracts the Facebook URL from a plugin iframe', function () {
    $result = (new StreamEmbedResolver)->resolve(
        '<iframe src="https://www.facebook.com/plugins/video.php?href=https%3A%2F%2Fwww.facebook.com%2Fvideo.php%3Fv%3D123&show_text=false"></iframe>',
        'example.test',
    );

    expect($result['ok'])->toBeTrue()
        ->and($result['platform'])->toBe(StreamPlatform::Facebook)
        ->and($result['source_href'])->toBe('https://www.facebook.com/video.php?v=123');
});

it('builds a YouTube embed from a supported URL', function (string $url) {
    $result = (new StreamEmbedResolver)->resolve($url, 'example.test');

    expect($result['ok'])->toBeTrue()
        ->and($result['platform'])->toBe(StreamPlatform::YouTube)
        ->and($result['embed_src'])->toBe('https://www.youtube.com/embed/dQw4w9WgXcQ')
        ->and($result['source_href'])->toBe('https://www.youtube.com/watch?v=dQw4w9WgXcQ');
})->with([
    'watch URL' => ['https://www.youtube.com/watch?v=dQw4w9WgXcQ'],
    'short URL' => ['https://youtu.be/dQw4w9WgXcQ'],
    'live URL' => ['https://www.youtube.com/live/dQw4w9WgXcQ'],
    'embed URL' => ['https://www.youtube.com/embed/dQw4w9WgXcQ'],
    'shorts URL' => ['https://www.youtube.com/shorts/dQw4w9WgXcQ'],
]);

it('builds a YouTube live embed from a channel ID', function () {
    $result = (new StreamEmbedResolver)->resolve('https://www.youtube.com/channel/UCabcdefghijklmnopqrstuv/live', 'example.test');

    expect($result['ok'])->toBeTrue()
        ->and($result['platform'])->toBe(StreamPlatform::YouTube)
        ->and($result['embed_src'])->toBe('https://www.youtube.com/embed/live_stream?channel=UCabcdefghijklmnopqrstuv')
        ->and($result['source_href'])->toBe('https://www.youtube.com/channel/UCabcdefghijklmnopqrstuv/live');
});

it('builds a Twitch embed with the current parent host', function () {
    $result = (new StreamEmbedResolver)->resolve('https://www.twitch.tv/esl_csgo', 'stream.example');

    expect($result['ok'])->toBeTrue()
        ->and($result['platform'])->toBe(StreamPlatform::Twitch)
        ->and($result['embed_src'])->toBe('https://player.twitch.tv/?channel=esl_csgo&parent=stream.example')
        ->and($result['source_href'])->toBe('https://www.twitch.tv/esl_csgo');
});

it('accepts a Twitch player URL and normalizes its source', function () {
    $result = (new StreamEmbedResolver)->resolve('https://player.twitch.tv/?channel=esl_csgo&parent=old.example', 'stream.example');

    expect($result['ok'])->toBeTrue()
        ->and($result['platform'])->toBe(StreamPlatform::Twitch)
        ->and($result['embed_src'])->toBe('https://player.twitch.tv/?channel=esl_csgo&parent=stream.example')
        ->and($result['source_href'])->toBe('https://www.twitch.tv/esl_csgo');
});

it('rejects live URLs from platforms without an official embed', function (string $url, string $reason) {
    $result = (new StreamEmbedResolver)->resolve($url, 'example.test');

    expect($result['ok'])->toBeFalse()
        ->and($result['platform'])->toBeNull()
        ->and($result['reason'])->toBe($reason);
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

it('rejects unsupported and non HTTPS URLs', function (string $url, string $reason) {
    $result = (new StreamEmbedResolver)->resolve($url, 'example.test');

    expect($result['ok'])->toBeFalse()
        ->and($result['reason'])->toBe($reason);
})->with([
    'unknown host' => [
        'https://example.com/live',
        'Solo se permiten transmisiones HTTPS de Facebook, YouTube o Twitch.',
    ],
    'http URL' => [
        'http://www.youtube.com/watch?v=dQw4w9WgXcQ',
        'La URL debe usar HTTPS.',
    ],
    'Twitch VOD' => [
        'https://www.twitch.tv/videos/123456789',
        'La URL de Twitch debe apuntar a un canal en vivo.',
    ],
]);

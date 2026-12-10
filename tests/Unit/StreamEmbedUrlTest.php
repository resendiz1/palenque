<?php

use App\Enums\StreamPlatform;
use App\Models\Stream;
use Illuminate\Http\Request;

it('adds muted autoplay params for youtube embeds', function () {
    $stream = new Stream([
        'platform' => StreamPlatform::YouTube,
        'embed_src' => 'https://www.youtube.com/embed/dQw4w9WgXcQ',
    ]);

    expect($stream->embedUrl())->toBe('https://www.youtube.com/embed/dQw4w9WgXcQ')
        ->and($stream->embedUrl(autoplay: true))
        ->toBe('https://www.youtube.com/embed/dQw4w9WgXcQ?autoplay=1&mute=1&playsinline=1');
});

it('keeps the channel query when autoplaying a youtube live embed', function () {
    $stream = new Stream([
        'platform' => StreamPlatform::YouTube,
        'embed_src' => 'https://www.youtube.com/embed/live_stream?channel=UCabcdefghijklmnopqrstuv',
    ]);

    expect($stream->embedUrl(autoplay: true))
        ->toBe('https://www.youtube.com/embed/live_stream?channel=UCabcdefghijklmnopqrstuv&autoplay=1&mute=1&playsinline=1');
});

it('overrides the twitch parent host and mutes autoplay', function () {
    app()->instance('request', Request::create('https://localhost'));

    $stream = new Stream([
        'platform' => StreamPlatform::Twitch,
        'embed_src' => 'https://player.twitch.tv/?channel=esl_csgo&parent=old.example',
    ]);

    expect($stream->embedUrl(autoplay: true))
        ->toBe('https://player.twitch.tv/?channel=esl_csgo&parent=localhost&autoplay=true&muted=true');
});

it('adds autoplay to the facebook plugin url', function () {
    $stream = new Stream([
        'platform' => StreamPlatform::Facebook,
        'embed_src' => 'https://www.facebook.com/plugins/video.php?href=https%3A%2F%2Fwww.facebook.com%2Fvideo.php%3Fv%3D123&show_text=false&width=800',
    ]);

    expect($stream->embedUrl(autoplay: true))
        ->toBe('https://www.facebook.com/plugins/video.php?href=https%3A%2F%2Fwww.facebook.com%2Fvideo.php%3Fv%3D123&show_text=false&width=800&autoplay=true');
});

it('returns null when there is no embed source', function () {
    $stream = new Stream([
        'platform' => StreamPlatform::YouTube,
        'embed_src' => null,
    ]);

    expect($stream->embedUrl(autoplay: true))->toBeNull();
});

<?php

namespace App\Services;

use App\Enums\StreamPlatform;

class StreamEmbedResolver
{
    /** @var array<int, string> */
    private const FACEBOOK_HOSTS = [
        'facebook.com',
        'fb.watch',
    ];

    /** @var array<int, string> */
    private const YOUTUBE_HOSTS = [
        'youtube.com',
        'youtu.be',
    ];

    /** @var array<int, string> */
    private const TWITCH_HOSTS = [
        'twitch.tv',
    ];

    /** @var array<int, string> */
    private const UNSUPPORTED_HOSTS = [
        'tiktok.com' => 'TikTok Live no permite embed oficial. Usa Facebook, YouTube o Twitch.',
        'instagram.com' => 'Instagram Live no permite embed oficial. Usa Facebook, YouTube o Twitch.',
    ];

    /** @var array<int, string> */
    private const TWITCH_RESERVED_PATHS = [
        'directory',
        'downloads',
        'friends',
        'inventory',
        'p',
        'search',
        'settings',
        'subscriptions',
        'videos',
        'wallet',
    ];

    /**
     * @return array{ok: bool, platform: ?StreamPlatform, embed_src: ?string, source_href: ?string, input: ?string, reason: ?string}
     */
    public function resolve(string $rawValue, string $parentHost): array
    {
        $value = trim($rawValue);

        if ($value === '') {
            return $this->result(true, null, null, null, null);
        }

        $srcValue = $value;
        $sourceValue = $value;

        if (preg_match('/^<iframe\b/i', $value) === 1) {
            if (preg_match('/<iframe\b[^>]*\bsrc=["\']([^"\']+)["\']/i', $value, $matches) !== 1) {
                return $this->result(false, null, null, null, $value, 'El código pegado no contiene un iframe válido.');
            }

            $srcValue = $matches[1];
            $sourceValue = $srcValue;
        }

        $srcParts = $this->parseUrl($srcValue);

        if ($srcParts === null) {
            return $this->result(false, null, null, null, $value, 'La URL o el src del iframe no es válido.');
        }

        $scheme = strtolower($srcParts['scheme'] ?? '');
        $host = strtolower($srcParts['host'] ?? '');

        if ($scheme !== 'https') {
            return $this->result(false, null, null, null, $value, 'La URL debe usar HTTPS.');
        }

        foreach (self::UNSUPPORTED_HOSTS as $unsupportedHost => $reason) {
            if ($this->hostMatches($host, $unsupportedHost)) {
                return $this->result(false, null, null, null, $value, $reason);
            }
        }

        if ($this->hostMatchesAny($host, self::FACEBOOK_HOSTS)) {
            return $this->resolveFacebook($srcParts, $sourceValue, $value);
        }

        if ($this->hostMatchesAny($host, self::YOUTUBE_HOSTS)) {
            return $this->resolveYouTube($srcParts, $value);
        }

        if ($this->hostMatchesAny($host, self::TWITCH_HOSTS)) {
            return $this->resolveTwitch($srcParts, $parentHost, $value);
        }

        return $this->result(false, null, null, null, $value, 'Solo se permiten transmisiones HTTPS de Facebook, YouTube o Twitch.');
    }

    public function iframeCode(string $embedSrc): string
    {
        $safe = htmlspecialchars($embedSrc, ENT_QUOTES);

        return '<iframe src="'.$safe.'" width="100%" height="100%" style="border:none;overflow:hidden" scrolling="no" frameborder="0" allowfullscreen="true" allow="autoplay; clipboard-write; encrypted-media; picture-in-picture; web-share"></iframe>';
    }

    /**
     * @param  array<string, mixed>  $srcParts
     * @return array{ok: bool, platform: ?StreamPlatform, embed_src: ?string, source_href: ?string, input: ?string, reason: ?string}
     */
    private function resolveFacebook(array $srcParts, string $sourceValue, string $value): array
    {
        $path = $srcParts['path'] ?? '/';

        if ($path === '/plugins/video.php') {
            parse_str($srcParts['query'] ?? '', $query);
            $href = $query['href'] ?? null;

            if (! is_string($href) || $href === '') {
                return $this->result(false, null, null, null, $value, 'El plugin no incluye una URL de Facebook válida.');
            }

            $target = $this->parseUrl($href);

            if ($target === null || ! $this->hostMatchesAny(strtolower($target['host'] ?? ''), self::FACEBOOK_HOSTS)) {
                return $this->result(false, null, null, null, $value, 'El plugin no incluye una URL de Facebook válida.');
            }

            return $this->result(true, StreamPlatform::Facebook, $this->buildFacebookPluginUrl($href), $href, $value);
        }

        $sourceHref = $this->normalizeUrl($sourceValue) ?? $sourceValue;

        return $this->result(true, StreamPlatform::Facebook, $this->buildFacebookPluginUrl($sourceHref), $sourceHref, $value);
    }

    /**
     * @param  array<string, mixed>  $srcParts
     * @return array{ok: bool, platform: ?StreamPlatform, embed_src: ?string, source_href: ?string, input: ?string, reason: ?string}
     */
    private function resolveYouTube(array $srcParts, string $value): array
    {
        $channelId = $this->youTubeLiveChannelId($srcParts);

        if ($channelId !== null) {
            return $this->result(
                true,
                StreamPlatform::YouTube,
                'https://www.youtube.com/embed/live_stream?channel='.$channelId,
                'https://www.youtube.com/channel/'.$channelId.'/live',
                $value,
            );
        }

        $videoId = $this->youTubeVideoId($srcParts);

        if ($videoId !== null) {
            return $this->result(
                true,
                StreamPlatform::YouTube,
                'https://www.youtube.com/embed/'.$videoId,
                'https://www.youtube.com/watch?v='.$videoId,
                $value,
            );
        }

        return $this->result(false, null, null, null, $value, 'La URL de YouTube no contiene un video en vivo válido. Usa la URL del video o el ID del canal (UC...).');
    }

    /**
     * @param  array<string, mixed>  $srcParts
     * @return array{ok: bool, platform: ?StreamPlatform, embed_src: ?string, source_href: ?string, input: ?string, reason: ?string}
     */
    private function resolveTwitch(array $srcParts, string $parentHost, string $value): array
    {
        $path = trim($srcParts['path'] ?? '/', '/');
        $segments = $path === '' ? [] : explode('/', $path);
        parse_str($srcParts['query'] ?? '', $query);

        if (isset($query['channel']) && is_string($query['channel']) && $this->isValidTwitchChannel($query['channel'])) {
            return $this->twitchResult($query['channel'], $parentHost, $value);
        }

        if (count($segments) === 1 && $this->isValidTwitchChannel($segments[0]) && ! in_array(strtolower($segments[0]), self::TWITCH_RESERVED_PATHS, true)) {
            return $this->twitchResult($segments[0], $parentHost, $value);
        }

        return $this->result(false, null, null, null, $value, 'La URL de Twitch debe apuntar a un canal en vivo.');
    }

    /**
     * @return array{ok: bool, platform: ?StreamPlatform, embed_src: ?string, source_href: ?string, input: ?string, reason: ?string}
     */
    private function twitchResult(string $channel, string $parentHost, string $value): array
    {
        $embedSrc = 'https://player.twitch.tv/?'.http_build_query([
            'channel' => $channel,
            'parent' => $parentHost,
        ]);

        return $this->result(true, StreamPlatform::Twitch, $embedSrc, 'https://www.twitch.tv/'.$channel, $value);
    }

    /**
     * @param  array<string, mixed>  $parts
     */
    private function youTubeVideoId(array $parts): ?string
    {
        $host = strtolower($parts['host'] ?? '');
        $path = $parts['path'] ?? '/';
        parse_str($parts['query'] ?? '', $query);

        if ($host === 'youtu.be') {
            $id = trim($path, '/');

            return $this->isValidYouTubeId($id) ? $id : null;
        }

        if ($path === '/embed/live_stream') {
            return null;
        }

        if (preg_match('#^/(?:embed|live|shorts)/([^/]+)$#', $path, $matches) === 1 && $this->isValidYouTubeId($matches[1])) {
            return $matches[1];
        }

        if ($path === '/watch' && isset($query['v']) && is_string($query['v']) && $this->isValidYouTubeId($query['v'])) {
            return $query['v'];
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $parts
     */
    private function youTubeLiveChannelId(array $parts): ?string
    {
        $path = $parts['path'] ?? '/';
        parse_str($parts['query'] ?? '', $query);

        if ($path === '/embed/live_stream' && isset($query['channel']) && is_string($query['channel']) && $this->isValidYouTubeChannelId($query['channel'])) {
            return $query['channel'];
        }

        if (preg_match('#^/channel/(UC[A-Za-z0-9_-]+)/live$#', $path, $matches) === 1) {
            return $matches[1];
        }

        return null;
    }

    private function isValidYouTubeId(string $id): bool
    {
        return preg_match('/^[A-Za-z0-9_-]{6,64}$/', $id) === 1;
    }

    private function isValidYouTubeChannelId(string $id): bool
    {
        return preg_match('/^UC[A-Za-z0-9_-]{10,}$/', $id) === 1;
    }

    private function isValidTwitchChannel(string $channel): bool
    {
        return preg_match('/^[A-Za-z0-9_]{3,25}$/', $channel) === 1;
    }

    private function buildFacebookPluginUrl(string $href): string
    {
        $query = http_build_query([
            'href' => $href,
            'show_text' => 'false',
            'width' => '800',
        ]);

        return 'https://www.facebook.com/plugins/video.php?'.$query;
    }

    private function hostMatchesAny(string $host, array $allowedHosts): bool
    {
        foreach ($allowedHosts as $allowedHost) {
            if ($this->hostMatches($host, $allowedHost)) {
                return true;
            }
        }

        return false;
    }

    private function hostMatches(string $host, string $allowedHost): bool
    {
        return $host === $allowedHost || str_ends_with($host, '.'.$allowedHost);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function parseUrl(string $url): ?array
    {
        $parts = parse_url($url);

        if ($parts === false || ! isset($parts['host'])) {
            return null;
        }

        return $parts;
    }

    private function normalizeUrl(string $url): ?string
    {
        $parts = $this->parseUrl($url);

        if ($parts === null) {
            return null;
        }

        $scheme = $parts['scheme'] ?? 'https';
        $host = strtolower($parts['host'] ?? '');
        $path = $parts['path'] ?? '/';
        $query = isset($parts['query']) ? '?'.$parts['query'] : '';
        $fragment = isset($parts['fragment']) ? '#'.$parts['fragment'] : '';

        return $scheme.'://'.$host.$path.$query.$fragment;
    }

    /**
     * @return array{ok: bool, platform: ?StreamPlatform, embed_src: ?string, source_href: ?string, input: ?string, reason: ?string}
     */
    private function result(bool $ok, ?StreamPlatform $platform, ?string $embedSrc, ?string $sourceHref, ?string $input, ?string $reason = null): array
    {
        return [
            'ok' => $ok,
            'platform' => $platform,
            'embed_src' => $embedSrc,
            'source_href' => $sourceHref,
            'input' => $input,
            'reason' => $reason,
        ];
    }
}

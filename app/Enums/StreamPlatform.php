<?php

namespace App\Enums;

enum StreamPlatform: string
{
    case Facebook = 'facebook';
    case YouTube = 'youtube';
    case Twitch = 'twitch';

    public function label(): string
    {
        return match ($this) {
            self::Facebook => 'Facebook',
            self::YouTube => 'YouTube',
            self::Twitch => 'Twitch',
        };
    }
}

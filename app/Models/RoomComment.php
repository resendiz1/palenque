<?php

namespace App\Models;

use Database\Factories\RoomCommentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['stream_id', 'user_id', 'body'])]
class RoomComment extends Model
{
    /** @use HasFactory<RoomCommentFactory> */
    use HasFactory;

    public function stream(): BelongsTo
    {
        return $this->belongsTo(Stream::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

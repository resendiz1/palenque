<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlatformWallet extends Model
{
    protected $fillable = ['available_balance'];

    protected function casts(): array
    {
        return [
            'available_balance' => 'decimal:2',
        ];
    }
}

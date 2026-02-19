<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HomeAssistantConfig extends Model
{
    protected $fillable = [
        'base_url',
        'access_token',
        'enabled',
        'last_checked_at',
        'last_error',
    ];

    protected $casts = [
        'access_token' => 'encrypted',
        'enabled' => 'boolean',
        'last_checked_at' => 'datetime',
    ];

    public static function current(): ?self
    {
        return self::query()->first();
    }
}

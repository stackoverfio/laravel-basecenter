<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Widget extends Model
{
    protected $fillable = [
        'key',
        'title',
        'type',
        'endpoint_url',
        'refresh_seconds',
        'order',
        'enabled',
    ];

    protected $casts = [
        'enabled' => 'boolean',
        'refresh_seconds' => 'integer',
        'order' => 'integer',
    ];

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('order')->orderBy('title');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Shortcut extends Model
{
    protected $fillable = [
        'title',
        'url',
        'icon',
        'color',
        'order',
        'enabled',
        'local_only',
    ];

    protected $casts = [
        'enabled' => 'boolean',
        'local_only' => 'boolean',
        'order' => 'integer',
    ];

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('order')->orderBy('title');
    }
}

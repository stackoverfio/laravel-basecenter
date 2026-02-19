<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppSetting extends Model
{
    public const SHORTCUT_COLORS = [
        'slate',
        'sky',
        'blue',
        'teal',
        'emerald',
        'lime',
        'amber',
        'orange',
        'rose',
        'violet',
        'cyan',
        'fuchsia',
    ];

    public const SHORTCUT_ICONS = [
        'home',
        'server-stack',
        'cpu-chip',
        'shield-check',
        'squares-2x2',
        'chart-bar',
        'globe-alt',
        'wrench-screwdriver',
        'cloud',
        'bolt',
        'media',
        'link',
    ];

    public const DEFAULT_SHORTCUT_ICON_COLORS = [
        'home' => 'teal',
        'server-stack' => 'blue',
        'cpu-chip' => 'orange',
        'shield-check' => 'violet',
        'squares-2x2' => 'emerald',
        'chart-bar' => 'sky',
        'globe-alt' => 'cyan',
        'wrench-screwdriver' => 'lime',
        'cloud' => 'slate',
        'bolt' => 'amber',
        'media' => 'rose',
        'link' => 'fuchsia',
    ];

    protected $fillable = [
        'shortcut_icon_colors',
        'show_widget_filters',
    ];

    protected $casts = [
        'shortcut_icon_colors' => 'array',
        'show_widget_filters' => 'boolean',
    ];

    public static function current(): ?self
    {
        return static::query()->orderByDesc('id')->first();
    }

    public static function resolvedShortcutIconColors(?array $overrides = null): array
    {
        $input = is_array($overrides) ? $overrides : [];

        $cleanOverrides = collect($input)
            ->filter(fn ($color, $icon) => in_array((string) $icon, self::SHORTCUT_ICONS, true))
            ->map(fn ($color) => (string) $color)
            ->filter(fn ($color) => in_array($color, self::SHORTCUT_COLORS, true))
            ->all();

        return array_replace(self::DEFAULT_SHORTCUT_ICON_COLORS, $cleanOverrides);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Shortcut;
use App\Models\Widget;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EditorController extends Controller
{
    private const SHORTCUT_COLORS = ['slate', 'sky', 'blue', 'teal', 'emerald', 'lime', 'amber', 'orange', 'rose', 'violet'];

    private const SHORTCUT_ICONS = [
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

    public function index(): View
    {
        return view('editor.index', [
            'shortcuts' => Shortcut::query()->ordered()->get(),
            'widgets' => Widget::query()->ordered()->get(),
            'shortcutColors' => self::SHORTCUT_COLORS,
            'shortcutIcons' => self::SHORTCUT_ICONS,
        ]);
    }

    public function storeShortcut(Request $request): RedirectResponse
    {
        Shortcut::query()->create($this->validateShortcut($request));

        return back()->with('status', 'Shortcut creato.');
    }

    public function updateShortcut(Request $request, Shortcut $shortcut): RedirectResponse
    {
        $shortcut->update($this->validateShortcut($request));

        return back()->with('status', 'Shortcut aggiornato.');
    }

    public function toggleShortcut(Shortcut $shortcut): RedirectResponse
    {
        $shortcut->update(['enabled' => ! $shortcut->enabled]);

        return back()->with('status', 'Shortcut aggiornato.');
    }

    public function destroyShortcut(Shortcut $shortcut): RedirectResponse
    {
        $shortcut->delete();

        return back()->with('status', 'Shortcut eliminato.');
    }

    public function storeWidget(Request $request): RedirectResponse
    {
        Widget::query()->create($this->validateWidget($request));

        return back()->with('status', 'Widget creato.');
    }

    public function updateWidget(Request $request, Widget $widget): RedirectResponse
    {
        $widget->update($this->validateWidget($request, $widget));

        return back()->with('status', 'Widget aggiornato.');
    }

    public function toggleWidget(Widget $widget): RedirectResponse
    {
        $widget->update(['enabled' => ! $widget->enabled]);

        return back()->with('status', 'Widget aggiornato.');
    }

    public function destroyWidget(Widget $widget): RedirectResponse
    {
        $widget->delete();

        return back()->with('status', 'Widget eliminato.');
    }

    private function validateShortcut(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'url' => ['required', 'url:http,https', 'max:2048'],
            'icon' => ['required', Rule::in(self::SHORTCUT_ICONS)],
            'color' => ['nullable', Rule::in(self::SHORTCUT_COLORS)],
            'order' => ['required', 'integer', 'min:0', 'max:100000'],
            'enabled' => ['sometimes', 'boolean'],
        ]) + [
            'enabled' => (bool) $request->boolean('enabled'),
        ];
    }

    private function validateWidget(Request $request, ?Widget $widget = null): array
    {
        $validated = $request->validate([
            'key' => [
                'required',
                'string',
                'max:80',
                'alpha_dash:ascii',
                Rule::unique('widgets', 'key')->ignore($widget?->id),
            ],
            'title' => ['required', 'string', 'max:120'],
            'type' => ['required', Rule::in(['json', 'ha_entity'])],
            'endpoint_url' => ['nullable', 'url:http,https', 'max:2048'],
            'refresh_seconds' => ['required', 'integer', 'min:5', 'max:3600'],
            'order' => ['required', 'integer', 'min:0', 'max:100000'],
            'enabled' => ['sometimes', 'boolean'],
        ]);

        if ($validated['type'] === 'json') {
            $request->validate([
                'endpoint_url' => ['required', 'url:http,https', 'max:2048'],
            ]);
        }

        return $validated + [
            'enabled' => (bool) $request->boolean('enabled'),
        ];
    }
}

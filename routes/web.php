<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EditorController;
use App\Http\Controllers\HomeAssistantController;
use Illuminate\Support\Facades\Route;

Route::middleware('internal-only')->group(function (): void {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/editor', [EditorController::class, 'index'])->name('editor.index');

    Route::post('/editor/shortcuts', [EditorController::class, 'storeShortcut'])->name('editor.shortcuts.store');
    Route::put('/editor/shortcuts/{shortcut}', [EditorController::class, 'updateShortcut'])->name('editor.shortcuts.update');
    Route::patch('/editor/shortcuts/{shortcut}/toggle', [EditorController::class, 'toggleShortcut'])->name('editor.shortcuts.toggle');
    Route::delete('/editor/shortcuts/{shortcut}', [EditorController::class, 'destroyShortcut'])->name('editor.shortcuts.destroy');

    Route::post('/editor/widgets', [EditorController::class, 'storeWidget'])->name('editor.widgets.store');
    Route::put('/editor/widgets/{widget}', [EditorController::class, 'updateWidget'])->name('editor.widgets.update');
    Route::patch('/editor/widgets/{widget}/toggle', [EditorController::class, 'toggleWidget'])->name('editor.widgets.toggle');
    Route::delete('/editor/widgets/{widget}', [EditorController::class, 'destroyWidget'])->name('editor.widgets.destroy');

    Route::get('/integrations/home-assistant', [HomeAssistantController::class, 'index'])->name('integrations.home-assistant.index');
    Route::post('/integrations/home-assistant', [HomeAssistantController::class, 'save'])->name('integrations.home-assistant.save');
    Route::post('/integrations/home-assistant/widget-presets/toggle', [HomeAssistantController::class, 'toggleWidgetPreset'])->name('integrations.home-assistant.widget-presets.toggle');
});

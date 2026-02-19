<?php

use App\Livewire\BaseCenterApp;
use App\Livewire\HomeAssistantEditor;
use App\Livewire\SettingsPage;
use Illuminate\Support\Facades\Route;

Route::middleware('internal-only')->group(function (): void {
    Route::get('/', BaseCenterApp::class)->name('dashboard');
    Route::redirect('/editor', '/?mode=editor')->name('editor.index');
    Route::get('/settings', SettingsPage::class)->name('settings.index');

    Route::get('/integrations/home-assistant', HomeAssistantEditor::class)->name('integrations.home-assistant.index');
});

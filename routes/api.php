<?php

use App\Http\Controllers\WidgetApiController;
use Illuminate\Support\Facades\Route;

Route::middleware('internal-only')->group(function (): void {
    Route::get('/widgets', [WidgetApiController::class, 'index']);
    Route::get('/widgets/{widget}/data', [WidgetApiController::class, 'data']);
    Route::post('/widgets/{widget}/action', [WidgetApiController::class, 'action']);
});

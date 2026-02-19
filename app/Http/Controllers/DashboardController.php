<?php

namespace App\Http\Controllers;

use App\Models\Shortcut;
use App\Models\Widget;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        return view('dashboard', [
            'shortcuts' => Shortcut::query()->where('enabled', true)->ordered()->get(),
            'widgets' => Widget::query()->where('enabled', true)->ordered()->get(),
        ]);
    }
}

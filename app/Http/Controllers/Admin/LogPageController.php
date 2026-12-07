<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\User;
use App\Services\LogPruneService;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class LogPageController extends Controller
{
    public function __invoke(): View
    {
        $days = (int) Setting::get('log_retention_days', '30');

        if ($days > 0 && ! Cache::get('logs_pruned_at')) {
            (new LogPruneService)->prune($days);
            Cache::put('logs_pruned_at', now(), now()->addHour());
        }

        $users = User::orderBy('name')->get(['id', 'name']);

        return view('admin.logs', compact('users'));
    }
}

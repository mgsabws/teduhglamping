<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class ActivityPageController extends Controller
{
    public function __invoke(): View
    {
        $days = (int) Setting::get('activity_retention_days', '30');

        if ($days > 0 && ! Cache::get('activity_pruned_at')) {
            ActivityLog::pruneOlderThan($days);
            Cache::put('activity_pruned_at', now(), now()->addHour());
        }

        return view('admin.activity');
    }
}

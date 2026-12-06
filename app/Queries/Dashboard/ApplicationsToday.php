<?php

namespace App\Queries\Dashboard;

use App\Models\Application;
use Carbon\CarbonImmutable;

class ApplicationsToday
{
    public static function count(): int
    {
        return Application::where('created_at', '>=', CarbonImmutable::today())->count();
    }
}

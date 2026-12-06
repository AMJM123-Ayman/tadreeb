<?php

use Illuminate\Support\Facades\Schedule;

// Only does anything on the public demo; see ResetDemo.
Schedule::command('tadreeb:reset-demo')->dailyAt('03:00')->when(fn () => config('tadreeb.demo'));

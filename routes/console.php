<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('schoolpulse:remind-overdue')->dailyAt('06:30');
Schedule::command('schoolpulse:purge --dry-run')->weeklyOn(1, '03:00');

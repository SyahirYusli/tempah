<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('reports:usage')->dailyAt('06:00');
Schedule::command('bookings:send-reminders')->hourly();

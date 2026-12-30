<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('proposals:send-reminders')->everyFiveMinutes()->withoutOverlapping();

// Sends queued notifications without a permanent worker, so one cron entry is
// enough on simple hosting. Set QUEUE_VIA_SCHEDULER=false when a worker runs.
Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=3')
    ->everyMinute()
    ->withoutOverlapping(5)
    ->when(fn () => config('queue.via_scheduler'));

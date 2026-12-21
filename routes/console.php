<?php

use App\Services\Cron\CronService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('cron:run-maintenance', function (CronService $cron) {
    $this->info('Running Sakhi Sevak background maintenance jobs...');
    $results = $cron->runAll();
    $this->table(
        ['Task', 'Count', 'Message'],
        collect($results)->map(fn ($r, $k) => [$k, $r['count'] ?? 0, $r['message'] ?? 'Done'])
    );
    $this->info('All maintenance jobs finished successfully.');
})->purpose('Run background maintenance tasks (timeouts, reminders, stale cleanup)');

Schedule::command('cron:run-maintenance')->everyFiveMinutes()->withoutOverlapping();

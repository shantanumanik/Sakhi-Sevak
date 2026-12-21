<?php

namespace App\Console\Commands;

use App\Services\Cron\CronService;
use Illuminate\Console\Command;

class RunSakhiSevakCron extends Command
{
    protected $signature = 'sakhisevak:cron';

    protected $description = 'Execute Sakhi Sevak automated background tasks (timeouts, reminders, unpaid cleanup, stale OTPs)';

    public function handle(CronService $cronService): int
    {
        $this->info('Starting Sakhi Sevak background maintenance tasks...');
        $results = $cronService->runAll();

        foreach ($results as $task => $data) {
            $this->line("- [{$task}]: ".($data['message'] ?? 'OK'));
        }

        $this->info('Sakhi Sevak background tasks completed successfully.');

        return Command::SUCCESS;
    }
}

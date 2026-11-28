<?php

namespace App\Console\Commands;

use App\Services\WeeklyDigestService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class WhatsAppWeeklyCommand extends Command
{
    protected $signature = 'app:whatsapp-weekly {--date= : Reference date (Y-m-d), default today; the post covers the following Monday–Sunday}';

    protected $description = 'Print the weekly holiday overview for the WhatsApp channel (copy & paste)';

    public function handle(WeeklyDigestService $digest): int
    {
        $date = $this->option('date')
            ? Carbon::parse($this->option('date'), 'Europe/Berlin')
            : Carbon::now('Europe/Berlin');

        foreach (explode("\n", $digest->build($date)) as $line) {
            $this->line($line);
        }

        return self::SUCCESS;
    }
}

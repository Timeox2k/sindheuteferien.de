<?php

namespace App\Console\Commands;

use App\Services\WeeklyDigestService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class WhatsAppWeeklyCommand extends Command
{
    protected $signature = 'app:whatsapp-weekly
        {--date= : Reference date (Y-m-d), default today; the post covers the following Monday–Sunday}
        {--discord : Also send the post to the Discord webhook (WHATSAPP_DISCORD_WEBHOOK_URL)}';

    protected $description = 'Print the weekly holiday overview for the WhatsApp channel (copy & paste)';

    // Discord allows 2000 characters per message; leave room for the code fences.
    private const DISCORD_CHUNK = 1900;

    public function handle(WeeklyDigestService $digest): int
    {
        $date = $this->option('date')
            ? Carbon::parse($this->option('date'), 'Europe/Berlin')
            : Carbon::now('Europe/Berlin');

        $post = $digest->build($date);

        foreach (explode("\n", $post) as $line) {
            $this->line($line);
        }

        if ($this->option('discord')) {
            return $this->sendToDiscord($post);
        }

        return self::SUCCESS;
    }

    private function sendToDiscord(string $post): int
    {
        $webhook = config('services.whatsapp.discord_webhook_url');

        if (blank($webhook)) {
            $this->error('WHATSAPP_DISCORD_WEBHOOK_URL is not set.');

            return self::FAILURE;
        }

        // The post goes into a code block so WhatsApp's *bold* markers survive copy & paste
        // (Discord would otherwise render and swallow them).
        $messages = array_merge(
            ['📲 **WhatsApp-Post für diese Woche** – Text aus dem Block kopieren und im Kanal einfügen:'],
            array_map(fn($chunk) => "```\n{$chunk}\n```", $this->chunk($post))
        );

        foreach ($messages as $content) {
            $response = Http::timeout(10)->post($webhook, ['content' => $content]);

            if ($response->failed()) {
                $this->error('Discord webhook failed: HTTP ' . $response->status());

                return self::FAILURE;
            }
        }

        $this->info('Sent to Discord.');

        return self::SUCCESS;
    }

    /**
     * Splits the post at line breaks into Discord-sized parts.
     */
    private function chunk(string $post): array
    {
        $chunks = [];
        $current = '';

        foreach (explode("\n", $post) as $line) {
            $candidate = $current === '' ? $line : $current . "\n" . $line;

            if (mb_strlen($candidate) > self::DISCORD_CHUNK && $current !== '') {
                $chunks[] = $current;
                $current = $line;
            } else {
                $current = $candidate;
            }
        }

        $chunks[] = $current;

        return $chunks;
    }
}

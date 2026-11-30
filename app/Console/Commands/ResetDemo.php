<?php

namespace App\Console\Commands;

use App\Models\Export;
use App\Models\Ticket;
use Database\Seeders\DemoSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Puts the public demo back to its seeded tickets. Visitors share it, so their
 * changes would otherwise pile up. Accounts are kept.
 */
class ResetDemo extends Command
{
    private const string LAST_RESET = 'demo-last-reset';

    private const int STALE_AFTER_SECONDS = 86400;

    protected $signature = 'demo:reset
        {--force : Do not ask for confirmation}
        {--if-stale : Only reset when the last reset is at least a day old}';

    protected $description = 'Delete every ticket and export, then seed the demo data again (demo mode only)';

    public function handle(): int
    {
        // Checked before anything else: this deletes real data anywhere but the demo.
        if (! config('helpdesk.demo_mode')) {
            $this->error('Demo mode is off, so nothing was deleted.');

            return self::FAILURE;
        }

        if ($this->option('if-stale') && now()->getTimestamp() - (int) Cache::get(self::LAST_RESET, 0) < self::STALE_AFTER_SECONDS) {
            $this->info('A reset is not due yet.');

            return self::SUCCESS;
        }

        if (! $this->option('force') && ! $this->confirm('Delete every ticket and export, and seed the demo data again?')) {
            return self::FAILURE;
        }

        $files = Export::query()->whereNotNull('path')->pluck('path')->all();

        // One transaction, so a visitor never sees the demo empty.
        DB::transaction(function (): void {
            Export::query()->delete();
            // Comments are deleted with their tickets.
            Ticket::query()->delete();
            $this->callSilently('db:seed', ['--class' => DemoSeeder::class, '--force' => true]);
        });

        Storage::disk('local')->delete($files);
        Cache::forever(self::LAST_RESET, now()->getTimestamp());

        $this->info('The demo data has been reset.');

        return self::SUCCESS;
    }
}

<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Console\Commands;

use Illuminate\Console\Command;
use VmEngine\SynAuth\Models\Api2faSession;
use VmEngine\SynAuth\Models\ApiToken;

class CleanExpiredTokensCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'synauth:clean-tokens
                            {--dry-run : Display what would be deleted without actually deleting}';

    /**
     * The console command description.
     */
    protected $description = 'Clean up expired API tokens and 2FA sessions';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $isDryRun = $this->option('dry-run');

        $this->info('Cleaning up expired API authentication data...');
        $this->newLine();

        // Clean expired API tokens
        $this->cleanExpiredTokens($isDryRun);

        // Clean expired 2FA sessions
        $this->cleanExpired2faSessions($isDryRun);

        $this->newLine();
        $this->info('Cleanup completed successfully!');

        return self::SUCCESS;
    }

    /**
     * Clean expired API tokens.
     */
    protected function cleanExpiredTokens(bool $isDryRun): void
    {
        $query = ApiToken::where('expires_at', '<=', now());

        $count = $query->count();

        if ($count === 0) {
            $this->line('✓ No expired API tokens found.');

            return;
        }

        if ($isDryRun) {
            $this->warn("⚠ Would delete {$count} expired API token(s) [DRY RUN]");

            // Show breakdown by type
            $accessCount = ApiToken::where('expires_at', '<=', now())
                ->where('type', ApiToken::TYPE_ACCESS)
                ->count();

            $refreshCount = ApiToken::where('expires_at', '<=', now())
                ->where('type', ApiToken::TYPE_REFRESH)
                ->count();

            $this->line("  - Access tokens: {$accessCount}");
            $this->line("  - Refresh tokens: {$refreshCount}");
        } else {
            $deleted = $query->delete();
            $this->line("✓ Deleted {$deleted} expired API token(s)");
        }
    }

    /**
     * Clean expired 2FA sessions.
     */
    protected function cleanExpired2faSessions(bool $isDryRun): void
    {
        $count = Api2faSession::deleteExpired();

        if ($count === 0) {
            $this->line('✓ No expired 2FA sessions found.');

            return;
        }

        if ($isDryRun) {
            $count = Api2faSession::where('otp_expires_at', '<=', now())->count();
            $this->warn("⚠ Would delete {$count} expired 2FA session(s) [DRY RUN]");
        } else {
            $this->line("✓ Deleted {$count} expired 2FA session(s)");
        }
    }
}

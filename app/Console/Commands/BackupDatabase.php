<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;

class BackupDatabase extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'backup:database {--retention= : Override backup retention days (default 14)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create a daily SQLite database snapshot and retain the latest 14 days of backups.';

    public function handle(): int
    {
        $connection = config('database.default');
        $driver = (string) config("database.connections.{$connection}.driver");

        if ($driver !== 'sqlite') {
            $this->info("Database driver is '{$driver}'. Use managed cloud snapshots or mysqldump/pg_dump for production backups.");

            return self::SUCCESS;
        }

        $databasePath = (string) config("database.connections.{$connection}.database");
        $backupDir = storage_path('app/private/backups');
        $retentionDays = (int) ($this->option('retention') ?: config('adwuma.backup_retention_days', 14));

        File::ensureDirectoryExists($backupDir);

        if ($databasePath === ':memory:' || ! File::exists($databasePath)) {
            $fallbackPath = database_path('database.sqlite');
            if (! File::exists($fallbackPath)) {
                $this->warn('No SQLite database file found to snapshot.');

                return self::FAILURE;
            }
            $databasePath = $fallbackPath;
        }

        $filename = 'adwumacheck-'.now()->format('Y-m-d-His').'.sqlite';
        $destination = $backupDir.DIRECTORY_SEPARATOR.$filename;

        File::copy($databasePath, $destination);

        // Prune snapshots older than retention window
        $cutoff = now()->subDays($retentionDays);
        $pruned = 0;

        foreach (File::files($backupDir) as $file) {
            if ($file->getExtension() !== 'sqlite') {
                continue;
            }

            $modifiedAt = Carbon::createFromTimestamp($file->getMTime());
            if ($modifiedAt->lt($cutoff)) {
                File::delete($file->getPathname());
                $pruned++;
            }
        }

        $this->info("SQLite backup saved to {$destination}. Pruned {$pruned} snapshot(s) older than {$retentionDays} days.");

        return self::SUCCESS;
    }
}

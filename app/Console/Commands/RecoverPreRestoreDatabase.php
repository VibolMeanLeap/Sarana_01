<?php

namespace App\Console\Commands;

use App\Services\BackupManager;
use Illuminate\Console\Command;
use Throwable;

class RecoverPreRestoreDatabase extends Command
{
    protected $signature = 'sarana:recover-pre-restore {filename : Exact pre-restore safety ZIP filename} {--confirm-overwrite : Confirm that the configured database will be overwritten}';

    protected $description = 'Recover the configured database from a verified Sarana pre-restore safety archive.';

    public function handle(BackupManager $backups): int
    {
        if (! $this->option('confirm-overwrite')) {
            $this->error('Recovery was not started. Add --confirm-overwrite and confirm the database replacement interactively.');

            return self::FAILURE;
        }

        $filename = (string) $this->argument('filename');
        $this->warn('This command replaces the configured database with the selected pre-restore snapshot.');
        $this->line('It does not modify uploaded-file directories. The failed restore stopped before the file-swap phase.');
        $this->line('Keep the original pre-restore ZIP unchanged.');

        if (! $this->confirm('Continue and overwrite the configured database?')) {
            $this->comment('Recovery cancelled.');

            return self::FAILURE;
        }

        try {
            $result = $backups->recoverDatabaseFromPreRestoreArchive($filename);
        } catch (Throwable $exception) {
            $this->error('Database recovery failed: '.$exception->getMessage());
            $this->line('Do not continue using Sarana. Keep the safety archive and current database untouched for further recovery.');

            return self::FAILURE;
        }

        $this->info('Database recovery completed successfully.');
        $this->line('Database: '.$result['database']);
        $this->line('Safety archive: '.$result['archive']);
        if (($result['missing_applied_migration_sources'] ?? []) !== []) {
            $this->warn('The restored snapshot still records '.count($result['missing_applied_migration_sources']).' applied migration source file(s) missing from this project.');
        }
        $this->comment('The database was restored only. Uploaded-file directories were not changed.');

        return self::SUCCESS;
    }
}

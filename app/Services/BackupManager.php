<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use ZipArchive;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use FilesystemIterator;
use Throwable;

class BackupManager
{
    private const ARCHIVE_PREFIX = 'coffee_backup_';

    /** Managed writable/upload directories included in a full application backup. */
    private const FORMAT_VERSION = 2;

    /**
     * Only application-owned upload directories are included. Never include
     * all of storage/app/private because that would recursively include backup
     * ZIPs, temporary restore data, sessions, and unrelated private files.
     */
    private const MANAGED_DIRECTORIES = [
        'public/images' => 'public/images',
        'public/uploads' => 'public/uploads',
        'storage/app/public' => 'storage/app/public',
        'storage/app/private/purchase-receipts' => 'storage/app/private/purchase-receipts',
    ];

    public function create(string $type = 'manual'): array
    {
        $this->ensureZipExtension();
        $this->ensureBackupDirectory();

        $connection = $this->databaseConnection();
        $workDirectory = $this->backupRoot().DIRECTORY_SEPARATOR.'.work_'.Str::uuid();
        File::ensureDirectoryExists($workDirectory);

        $sqlPath = $workDirectory.DIRECTORY_SEPARATOR.'database.sql';
        $archiveName = self::ARCHIVE_PREFIX.now()->format('Ymd_His').'_'.$this->safeType($type).'_'.Str::lower(Str::random(8)).'.zip';
        $archivePath = $this->backupRoot().DIRECTORY_SEPARATOR.$archiveName;

        try {
            $this->dumpDatabase($connection, $sqlPath);
            $removedEmptyDefiners = $this->sanitizeEmptyDefiners($sqlPath);
            if ($removedEmptyDefiners > 0) {
                Log::warning('Removed empty database object DEFINER clauses from the SQL backup dump.', [
                    'count' => $removedEmptyDefiners,
                ]);
            }

            $fileManifest = $this->collectApplicationFiles();
            $schemaManifest = $this->collectSchemaMetadata();
            $dumpMigrations = $this->readAppliedMigrationsFromDump($sqlPath);
            $manifestMigrations = $schemaManifest['applied_migrations'];
            sort($dumpMigrations);
            sort($manifestMigrations);
            if ($dumpMigrations !== $manifestMigrations) {
                throw new RuntimeException('The database migration state changed while the backup was being created. No archive was saved; please create the backup again.');
            }
            $databaseManifest = [
                'entry' => 'database.sql',
                'size' => (int) filesize($sqlPath),
                'sha256' => $this->sha256File($sqlPath),
            ];

            $manifest = [
                'format' => 'sarana-coffee-backup',
                'format_version' => self::FORMAT_VERSION,
                'application' => (string) config('app.name', 'Coffee Shop'),
                'application_version' => (string) (config('app.version') ?: env('APP_VERSION', 'unversioned')),
                'framework_version' => app()->version(),
                'php_version' => PHP_VERSION,
                'created_at' => now()->toIso8601String(),
                'type' => $this->safeType($type),
                'database' => [
                    'driver' => $connection['driver'],
                    'name' => $connection['database'],
                ],
                'schema' => $schemaManifest,
                'managed_directories' => array_keys(self::MANAGED_DIRECTORIES),
                'database_dump' => $databaseManifest,
                'files' => $fileManifest,
            ];

            $zip = new ZipArchive();
            $openResult = $zip->open($archivePath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
            if ($openResult !== true) {
                throw new RuntimeException('Could not create the backup ZIP archive. Check that the backup folder is writable.');
            }

            try {
                if (! $zip->addFile($sqlPath, 'database.sql')) {
                    throw new RuntimeException('Could not add the database dump to the backup archive.');
                }

                foreach ($fileManifest as $file) {
                    $source = $file['source'];
                    if (! $zip->addFile($source, $file['entry'])) {
                        throw new RuntimeException('Could not add an application file to the backup archive: '.$file['entry']);
                    }
                }

                $publicManifest = [
                    'format' => $manifest['format'],
                    'format_version' => $manifest['format_version'],
                    'application' => $manifest['application'],
                    'application_version' => $manifest['application_version'],
                    'framework_version' => $manifest['framework_version'],
                    'php_version' => $manifest['php_version'],
                    'created_at' => $manifest['created_at'],
                    'type' => $manifest['type'],
                    'database' => $manifest['database'],
                    'schema' => $manifest['schema'],
                    'managed_directories' => $manifest['managed_directories'],
                    'database_dump' => $manifest['database_dump'],
                    'files' => array_map(fn (array $file) => [
                        'entry' => $file['entry'],
                        'size' => $file['size'],
                        'sha256' => $file['sha256'],
                    ], $manifest['files']),
                ];

                if (! $zip->addFromString('manifest.json', json_encode($publicManifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR))) {
                    throw new RuntimeException('Could not write the backup manifest.');
                }
            } finally {
                $zip->close();
            }

            if (! is_file($archivePath) || filesize($archivePath) < 100) {
                throw new RuntimeException('The backup archive was not created correctly.');
            }

            @chmod($archivePath, 0600);

            return $this->describeBackup($archivePath);
        } catch (Throwable $exception) {
            if (is_file($archivePath)) {
                @unlink($archivePath);
            }

            throw $exception;
        } finally {
            File::deleteDirectory($workDirectory);
        }
    }

    /** Return newest-first metadata for generated backup archives. */
    public function all(): array
    {
        $this->ensureBackupDirectory();
        $paths = glob($this->backupRoot().DIRECTORY_SEPARATOR.self::ARCHIVE_PREFIX.'*.zip') ?: [];
        rsort($paths, SORT_STRING);

        return array_values(array_filter(array_map(function (string $path) {
            try {
                return $this->describeBackup($path);
            } catch (Throwable $exception) {
                Log::warning('Unable to read backup archive metadata.', [
                    'file' => basename($path),
                    'error' => $exception->getMessage(),
                ]);

                return [
                    'filename' => basename($path),
                    'created_at' => date(DATE_ATOM, (int) @filemtime($path)),
                    'type' => 'unknown',
                    'size' => (int) @filesize($path),
                    'file_count' => null,
                    'database' => null,
                    'status' => 'Metadata unavailable',
                ];
            }
        }, $paths)));
    }

    public function getBackupPath(string $filename): string
    {
        $this->assertSafeFilename($filename);
        $path = $this->backupRoot().DIRECTORY_SEPARATOR.$filename;

        abort_unless(is_file($path), 404, 'Backup file not found.');

        return $path;
    }

    public function delete(string $filename): void
    {
        $path = $this->getBackupPath($filename);
        if (! @unlink($path)) {
            throw new RuntimeException('Could not delete the selected backup file.');
        }
    }

    /** Restore a previously stored archive or an uploaded ZIP file. */
    public function restore(string $archivePath): array
    {
        $this->ensureZipExtension();
        $this->ensureBackupDirectory();

        if (! is_file($archivePath)) {
            throw new RuntimeException('The selected backup archive could not be found.');
        }

        $zip = new ZipArchive();
        $openResult = $zip->open($archivePath);
        if ($openResult !== true) {
            throw new RuntimeException('The selected file is not a valid ZIP archive.');
        }

        $stageDirectory = $this->backupRoot().DIRECTORY_SEPARATOR.'.restore_'.Str::uuid();
        File::ensureDirectoryExists($stageDirectory);
        $sqlPath = $stageDirectory.DIRECTORY_SEPARATOR.'database.sql';
        $safetyBackupPath = null;
        $safetyBackupFilename = null;
        $databaseImportStarted = false;

        try {
            $manifestContent = $zip->getFromName('manifest.json');
            if (! is_string($manifestContent)) {
                throw new RuntimeException('This ZIP does not contain a Sarana backup manifest.');
            }

            try {
                $manifest = json_decode($manifestContent, true, 512, JSON_THROW_ON_ERROR);
            } catch (Throwable) {
                throw new RuntimeException('The backup manifest is damaged or unreadable.');
            }

            $this->validateManifest($manifest, $zip);
            $this->extractAndVerifyDatabase($zip, $manifest, $sqlPath);
            $restorePlan = $this->preflightRestore($manifest, $sqlPath);
            $managedDirectories = $this->managedDirectoriesForManifest($manifest);
            $this->assertManagedDirectoryTargetsSafe($managedDirectories);
            $this->stageAndVerifyFiles($zip, $manifest, $stageDirectory, $managedDirectories);

            // The safety copy is created only after archive, checksum, migration,
            // and all uploaded-file checks have passed.
            $safetyBackup = $this->create('pre_restore');
            $safetyBackupFilename = $safetyBackup['filename'];
            $safetyBackupPath = $this->getBackupPath($safetyBackupFilename);

            // An import can fail after it has already changed some tables, so
            // mark it as started before invoking the external mysql client.
            $databaseImportStarted = true;
            DB::disconnect();
            $this->importDatabase($sqlPath);
            DB::purge();

            $appliedMigrations = $this->applyPendingMigrations($restorePlan['pending_migrations']);

            // Files are swapped only after the database and any newer migrations
            // have been restored successfully.
            $this->replaceManagedDirectories($stageDirectory, $managedDirectories);

            return [
                'safety_backup' => $safetyBackupFilename,
                'restored_database' => (string) ($manifest['database']['name'] ?? 'database'),
                'restored_files' => count($manifest['files']),
                'backup_created_at' => (string) $manifest['created_at'],
                'applied_migrations' => count($appliedMigrations),
                'missing_applied_migration_sources' => $restorePlan['missing_applied_migration_sources'] ?? [],
                'backup_format_version' => (int) ($manifest['format_version'] ?? 1),
                'legacy_backup' => (int) ($manifest['format_version'] ?? 1) < self::FORMAT_VERSION,
            ];
        } catch (Throwable $exception) {
            if ($databaseImportStarted && $safetyBackupPath !== null && is_file($safetyBackupPath)) {
                try {
                    $this->restoreDatabaseFromSafetyArchive($safetyBackupPath, $stageDirectory);
                    Log::warning('A failed backup restore was automatically rolled back to its pre-restore database.', [
                        'archive' => basename($archivePath),
                        'safety_backup' => $safetyBackupFilename,
                        'restore_error' => $exception->getMessage(),
                    ]);

                    throw new RuntimeException(
                        'Restore was cancelled. Sarana automatically restored the database to its previous state using safety backup '.$safetyBackupFilename.'. Reason: '.$exception->getMessage(),
                        previous: $exception
                    );
                } catch (Throwable $rollbackException) {
                    if (str_starts_with($rollbackException->getMessage(), 'Restore was cancelled.')) {
                        throw $rollbackException;
                    }

                    Log::critical('Automatic database rollback after a failed restore also failed.', [
                        'archive' => basename($archivePath),
                        'safety_backup' => $safetyBackupFilename,
                        'restore_error' => $exception->getMessage(),
                        'rollback_error' => $rollbackException->getMessage(),
                    ]);

                    throw new RuntimeException(
                        'Restore failed and automatic rollback could not be completed. Do not continue using the application until the database is recovered. The pre-restore safety archive is '.$safetyBackupFilename.'. Restore error: '.$exception->getMessage().' Rollback error: '.$rollbackException->getMessage(),
                        previous: $exception
                    );
                }
            }

            throw $exception;
        } finally {
            $zip->close();
            File::deleteDirectory($stageDirectory);
        }
    }

    /**
     * Emergency database-only recovery from a pre-restore safety archive.
     * This deliberately skips creating another safety backup because the
     * currently configured database may already be partially restored.
     * Managed upload directories are not changed: the failed normal restore
     * stopped during SQL import, before its file-swap phase.
     */
    public function recoverDatabaseFromPreRestoreArchive(string $filename): array
    {
        $this->ensureZipExtension();
        $this->ensureBackupDirectory();

        if (preg_match('/\Acoffee_backup_\d{8}_\d{6}_pre_restore_[a-z0-9]{8}\.zip\z/i', $filename) !== 1) {
            throw new RuntimeException('Emergency recovery accepts only a Sarana pre_restore safety archive filename.');
        }

        $archivePath = $this->getBackupPath($filename);
        $zip = new ZipArchive();
        if ($zip->open($archivePath) !== true) {
            throw new RuntimeException('The pre-restore safety archive could not be opened.');
        }

        $stageDirectory = $this->backupRoot().DIRECTORY_SEPARATOR.'.emergency_recovery_'.Str::uuid();
        File::ensureDirectoryExists($stageDirectory);
        $sqlPath = $stageDirectory.DIRECTORY_SEPARATOR.'database.sql';

        try {
            $manifestContent = $zip->getFromName('manifest.json');
            if (! is_string($manifestContent)) {
                throw new RuntimeException('The pre-restore safety archive has no manifest.');
            }

            try {
                $manifest = json_decode($manifestContent, true, 512, JSON_THROW_ON_ERROR);
            } catch (Throwable) {
                throw new RuntimeException('The pre-restore safety archive manifest is damaged or unreadable.');
            }

            $this->validateManifest($manifest, $zip);
            if (($manifest['type'] ?? null) !== 'pre_restore') {
                throw new RuntimeException('The selected archive is not marked as a pre-restore safety backup.');
            }

            $connection = $this->databaseConnection();
            $archiveDatabase = (string) ($manifest['database']['name'] ?? '');
            $archiveDriver = strtolower((string) ($manifest['database']['driver'] ?? ''));
            if ($archiveDatabase === '' || $archiveDatabase !== $connection['database']) {
                throw new RuntimeException('The safety archive database name does not match the configured DB_DATABASE. Recovery was stopped.');
            }
            if ($archiveDriver !== '' && $archiveDriver !== strtolower($connection['driver'])) {
                throw new RuntimeException('The safety archive database driver does not match the configured database driver. Recovery was stopped.');
            }

            $this->extractAndVerifyDatabase($zip, $manifest, $sqlPath);
            $restorePlan = $this->preflightRestore($manifest, $sqlPath);
            if (($restorePlan['pending_migrations'] ?? []) !== []) {
                throw new RuntimeException('The pre-restore archive requires newer migration files. Use the matching application source before database recovery.');
            }

            DB::disconnect();
            try {
                // importDatabase() removes invalid empty DEFINER clauses from
                // the verified temporary SQL copy before MariaDB processes it.
                $this->importDatabase($sqlPath);
            } finally {
                DB::purge();
            }

            return [
                'archive' => $filename,
                'database' => $archiveDatabase,
                'created_at' => (string) ($manifest['created_at'] ?? ''),
                'missing_applied_migration_sources' => $restorePlan['missing_applied_migration_sources'] ?? [],
            ];
        } finally {
            $zip->close();
            File::deleteDirectory($stageDirectory);
        }
    }

    /** Remove archives older than the configured retention period. */
    public function prune(): int
    {
        $retentionDays = max(0, (int) config('backup.retention_days', 30));
        if ($retentionDays === 0) {
            return 0;
        }

        $cutoff = now()->subDays($retentionDays)->getTimestamp();
        $deleted = 0;

        foreach (glob($this->backupRoot().DIRECTORY_SEPARATOR.self::ARCHIVE_PREFIX.'*.zip') ?: [] as $path) {
            if (is_file($path) && (int) filemtime($path) < $cutoff && @unlink($path)) {
                $deleted++;
            }
        }

        return $deleted;
    }

    private function databaseConnection(): array
    {
        $connection = DB::connection();
        $config = $connection->getConfig();
        $driver = strtolower((string) ($config['driver'] ?? ''));

        if (! in_array($driver, ['mysql', 'mariadb'], true)) {
            throw new RuntimeException('Automated backups currently support MySQL and MariaDB. The configured database driver is "'.$driver.'".');
        }

        $database = (string) $connection->getDatabaseName();
        if ($database === '') {
            throw new RuntimeException('No database name is configured. Check DB_DATABASE in your .env file.');
        }

        return [
            'driver' => $driver,
            'database' => $database,
            'host' => (string) ($config['host'] ?? '127.0.0.1'),
            'port' => (string) ($config['port'] ?? '3306'),
            'username' => (string) ($config['username'] ?? ''),
            'password' => (string) ($config['password'] ?? ''),
            'socket' => (string) ($config['unix_socket'] ?? ''),
        ];
    }

    /** Capture the database migration state and hashes of migration source files. */
    private function collectSchemaMetadata(): array
    {
        if (! DB::getSchemaBuilder()->hasTable('migrations')) {
            throw new RuntimeException('The Laravel migrations table does not exist. Run the project migrations before creating a schema-aware backup.');
        }

        $applied = DB::table('migrations')->orderBy('migration')->pluck('migration')
            ->map(fn ($name) => (string) $name)
            ->unique()
            ->values()
            ->all();

        $migrationFiles = $this->migrationFileMap();
        $missingAppliedMigrationFiles = array_values(array_diff($applied, array_keys($migrationFiles)));
        sort($missingAppliedMigrationFiles);

        // An applied migration's source file is not required to dump the live
        // database: its schema changes are already present in the database
        // snapshot. Record missing source files as a compatibility warning
        // instead of preventing backup creation. Restore must never replay
        // these historical migrations; it restores the complete SQL snapshot.

        // Record the full set of migration files present at backup time. This
        // distinguishes genuinely new migrations added later from older files
        // that the project may have applied manually and not recorded in the
        // Laravel migrations table.
        $checksums = [];
        foreach ($migrationFiles as $migration => $file) {
            $checksums[$migration] = $this->migrationFileChecksum($file);
        }
        ksort($checksums);
        $available = array_keys($migrationFiles);

        return [
            'migrations_table_present' => true,
            'applied_migrations' => $applied,
            'available_migrations' => $available,
            'missing_applied_migrations' => $missingAppliedMigrationFiles,
            'migration_checksums' => $checksums,
        ];
    }

    /** @return array<string, string> Migration name => absolute source path. */
    private function migrationFileMap(): array
    {
        $files = glob(database_path('migrations/*.php')) ?: [];
        $map = [];
        foreach ($files as $file) {
            $name = pathinfo($file, PATHINFO_FILENAME);
            if ($name !== '') {
                $map[$name] = $file;
            }
        }
        ksort($map);

        return $map;
    }

    private function dumpDatabase(array $connection, string $sqlPath): void
    {
        $binary = $this->resolveDatabaseBinary('mysql_dump_path', 'mysqldump');
        $command = [
            $binary,
            '--default-character-set=utf8mb4',
            '--single-transaction',
            '--quick',
            '--skip-lock-tables',
            '--routines',
            '--triggers',
            '--events',
            '--hex-blob',
            '--result-file='.$sqlPath,
        ];

        $this->appendConnectionArguments($command, $connection);
        $command[] = $connection['database'];

        $process = new Process($command, base_path(), $this->databaseClientEnvironment($connection['password']));
        $process->setTimeout(1800);
        $process->run();

        if (! $process->isSuccessful()) {
            $detail = trim($process->getErrorOutput());
            $hint = str_contains($detail, '10106')
                ? ' Windows could not initialize its network provider for mysqldump. The backup process now inherits the Windows system environment; if this error also occurs when running mysqldump directly from CMD, repair Winsock with an elevated Command Prompt using: netsh winsock reset, then restart Windows.'
                : '';

            throw new RuntimeException('Database backup failed. Check the MySQL/MariaDB tools and database permissions.'.($detail !== '' ? ' '.$detail : '').$hint);
        }

        if (! is_file($sqlPath) || filesize($sqlPath) < 1) {
            throw new RuntimeException('MySQL did not create a database dump.');
        }
    }

    /**
     * MariaDB rejects an empty DEFINER value inside a versioned SQL comment
     * with ERROR 1959: Invalid role specification.
     * Verify the archive checksum before calling this method, then normalize
     * only this invalid empty clause in the extracted temporary SQL file.
     * Non-empty DEFINER clauses and all database objects remain unchanged.
     *
     * @return int Number of empty DEFINER clauses removed.
     */
    private function sanitizeEmptyDefiners(string $sqlPath): int
    {
        if (! is_file($sqlPath) || ! is_readable($sqlPath)) {
            throw new RuntimeException('The SQL dump is unavailable for DEFINER compatibility checks.');
        }

        $source = fopen($sqlPath, 'rb');
        if ($source === false) {
            throw new RuntimeException('Could not open the SQL dump for DEFINER compatibility checks.');
        }

        $temporaryPath = $sqlPath.'.normalized_'.Str::lower(Str::random(8));
        $target = fopen($temporaryPath, 'wb');
        if ($target === false) {
            fclose($source);
            throw new RuntimeException('Could not create a temporary normalized SQL dump.');
        }

        $removed = 0;
        $pattern = '~/\*!\d{5}\s+DEFINER\s*=\s*``(?:\s*@\s*``)?\s*\*/~i';

        try {
            while (($line = fgets($source)) !== false) {
                $normalizedLine = preg_replace_callback(
                    $pattern,
                    static function (array $matches) use (&$removed): string {
                        $removed++;

                        return '';
                    },
                    $line
                );

                if ($normalizedLine === null) {
                    throw new RuntimeException('Could not normalize an empty DEFINER clause in the SQL dump.');
                }

                $length = strlen($normalizedLine);
                $written = 0;
                while ($written < $length) {
                    $count = fwrite($target, substr($normalizedLine, $written));
                    if ($count === false || $count === 0) {
                        throw new RuntimeException('Could not write the normalized SQL dump.');
                    }
                    $written += $count;
                }
            }

            if (! feof($source)) {
                throw new RuntimeException('Could not read the SQL dump completely during DEFINER normalization.');
            }
        } catch (Throwable $exception) {
            fclose($source);
            fclose($target);
            @unlink($temporaryPath);
            throw $exception;
        }

        fclose($source);
        fclose($target);

        if ($removed === 0) {
            @unlink($temporaryPath);

            return 0;
        }

        // Rename through a same-directory backup so this works on Windows,
        // where rename() may not overwrite an existing destination file.
        $originalPath = $sqlPath.'.before_normalization_'.Str::lower(Str::random(8));
        if (! @rename($sqlPath, $originalPath)) {
            @unlink($temporaryPath);
            throw new RuntimeException('Could not preserve the original SQL dump before applying DEFINER compatibility normalization.');
        }

        if (! @rename($temporaryPath, $sqlPath)) {
            @rename($originalPath, $sqlPath);
            @unlink($temporaryPath);
            throw new RuntimeException('Could not install the normalized SQL dump. The original SQL dump was preserved.');
        }

        @unlink($originalPath);

        return $removed;
    }

    private function importDatabase(string $sqlPath): void
    {
        // Existing V2 ZIPs may contain empty DEFINER clauses. Normalize only
        // after extractAndVerifyDatabase() has validated the original archive
        // size and SHA-256, so checksum verification remains meaningful.
        $removedEmptyDefiners = $this->sanitizeEmptyDefiners($sqlPath);
        if ($removedEmptyDefiners > 0) {
            Log::warning('Removed empty database object DEFINER clauses before SQL import.', [
                'count' => $removedEmptyDefiners,
            ]);
        }

        $connection = $this->databaseConnection();
        $binary = $this->resolveDatabaseBinary('mysql_path', 'mysql');
        $command = [$binary, '--default-character-set=utf8mb4'];
        $this->appendConnectionArguments($command, $connection);
        $command[] = $connection['database'];

        $input = fopen($sqlPath, 'rb');
        if ($input === false) {
            throw new RuntimeException('Could not read the verified SQL dump.');
        }

        try {
            $process = new Process($command, base_path(), $this->databaseClientEnvironment($connection['password']), $input);
            $process->setTimeout(3600);
            $process->run();

            if (! $process->isSuccessful()) {
                $detail = trim($process->getErrorOutput());
                throw new RuntimeException('The database restore failed. The database may be partially restored; use the automatically-created pre-restore backup if needed.'.($detail !== '' ? ' '.$detail : ''));
            }
        } finally {
            fclose($input);
        }
    }

    /**
     * Build a safe environment for MySQL command-line tools.
     *
     * On Windows, child processes launched from Apache/PHP may not receive
     * SYSTEMROOT/WINDIR consistently. MySQL needs the Windows networking
     * provider DLLs to initialize Winsock, otherwise it can fail with
     * CR_IPSOCK_ERROR / WSAEPROVIDERFAILEDINIT (10106).
     */
    private function databaseClientEnvironment(string $password): array
    {
        $environment = ['MYSQL_PWD' => $password];

        if (PHP_OS_FAMILY !== 'Windows') {
            return $environment;
        }

        foreach (['SYSTEMROOT', 'WINDIR', 'PATH', 'TEMP', 'TMP', 'COMSPEC'] as $name) {
            $value = $this->readEnvironmentVariable($name);
            if ($value !== null) {
                $environment[$name] = $value;
            }
        }

        // If Apache did not expose SYSTEMROOT, detect common Windows locations.
        if (empty($environment['SYSTEMROOT'])) {
            foreach (['C:\Windows', 'D:\Windows', 'C:\WinNT', 'D:\WinNT'] as $candidate) {
                if (is_dir($candidate)) {
                    $environment['SYSTEMROOT'] = $candidate;
                    break;
                }
            }
        }

        if (! empty($environment['SYSTEMROOT']) && empty($environment['WINDIR'])) {
            $environment['WINDIR'] = $environment['SYSTEMROOT'];
        }

        return $environment;
    }

    /** Read a Windows environment variable case-insensitively from PHP/getenv. */
    private function readEnvironmentVariable(string $name): ?string
    {
        $value = getenv($name);
        if ($value !== false && $value !== '') {
            return (string) $value;
        }

        foreach ([$_SERVER ?? [], $_ENV ?? []] as $source) {
            foreach ($source as $key => $candidate) {
                if (strcasecmp((string) $key, $name) === 0 && is_scalar($candidate) && (string) $candidate !== '') {
                    return (string) $candidate;
                }
            }
        }

        return null;
    }

    private function appendConnectionArguments(array &$command, array $connection): void
    {
        if ($connection['socket'] !== '') {
            $command[] = '--socket='.$connection['socket'];
        } else {
            $command[] = '--host='.$connection['host'];
            $command[] = '--port='.$connection['port'];
        }

        if ($connection['username'] !== '') {
            $command[] = '--user='.$connection['username'];
        }
    }

    private function resolveDatabaseBinary(string $configKey, string $name): string
    {
        $configured = trim((string) config('backup.'.$configKey, ''));
        if ($configured !== '') {
            if (is_file($configured)) {
                return $configured;
            }

            $resolved = (new ExecutableFinder())->find($configured);
            if ($resolved !== null) {
                return $resolved;
            }

            throw new RuntimeException('The configured '.$name.' path does not exist. Check BACKUP_'.strtoupper($configKey === 'mysql_dump_path' ? 'MYSQLDUMP' : 'MYSQL').'_PATH in .env.');
        }

        $alternatives = $name === 'mysqldump' ? ['mysqldump', 'mariadb-dump'] : ['mysql', 'mariadb'];
        $candidates = [];
        if (PHP_OS_FAMILY === 'Windows') {
            foreach (['D:\Xamm', 'D:\XAMPP', 'D:\xampp', 'C:\xampp', 'C:\Xampp'] as $xampp) {
                foreach ($alternatives as $alternative) {
                    $candidates[] = $xampp.'\\mysql\\bin\\'.$alternative.'.exe';
                }
            }
        } else {
            foreach ($alternatives as $alternative) {
                $candidates[] = '/usr/bin/'.$alternative;
                $candidates[] = '/usr/local/bin/'.$alternative;
                $candidates[] = '/opt/homebrew/bin/'.$alternative;
            }
        }

        foreach ($candidates as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        $finder = new ExecutableFinder();
        foreach ($alternatives as $alternative) {
            $resolved = $finder->find($alternative);
            if ($resolved !== null) {
                return $resolved;
            }
        }

        throw new RuntimeException('Could not find '.$name.'. Install MySQL/MariaDB client tools or set BACKUP_'.strtoupper($configKey === 'mysql_dump_path' ? 'MYSQLDUMP' : 'MYSQL').'_PATH in your .env file.');
    }

    /** @return array<int, array{entry:string,size:int,sha256:string,source:string}> */
    private function collectApplicationFiles(): array
    {
        $files = [];
        foreach (self::MANAGED_DIRECTORIES as $archiveDirectory => $sourceDirectory) {
            $absoluteDirectory = base_path($sourceDirectory);
            if (! is_dir($absoluteDirectory) || is_link($absoluteDirectory)) {
                continue;
            }

            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($absoluteDirectory, FilesystemIterator::SKIP_DOTS)
            );

            foreach ($iterator as $fileInfo) {
                if (! $fileInfo->isFile() || $fileInfo->isLink()) {
                    continue;
                }

                $source = $fileInfo->getPathname();
                $relative = ltrim(str_replace('\\', '/', substr($source, strlen($absoluteDirectory))), '/');
                if ($relative === '' || $this->hasUnsafePathSegment($relative)) {
                    continue;
                }

                $files[] = [
                    'entry' => 'files/'.$archiveDirectory.'/'.$relative,
                    'size' => (int) $fileInfo->getSize(),
                    'sha256' => $this->sha256File($source),
                    'source' => $source,
                ];
            }
        }

        return $files;
    }

    private function validateManifest(mixed $manifest, ZipArchive $zip): void
    {
        $formatVersion = is_array($manifest) ? (int) ($manifest['format_version'] ?? 0) : 0;
        if (! is_array($manifest)
            || ($manifest['format'] ?? null) !== 'sarana-coffee-backup'
            || ! in_array($formatVersion, [1, self::FORMAT_VERSION], true)
            || ! is_array($manifest['database_dump'] ?? null)
            || ! is_array($manifest['files'] ?? null)) {
            throw new RuntimeException('This backup format is not supported or the manifest is incomplete.');
        }

        if ($formatVersion >= 2) {
            if (! is_array($manifest['schema'] ?? null)
                || ($manifest['schema']['migrations_table_present'] ?? false) !== true
                || ! is_array($manifest['schema']['applied_migrations'] ?? null)
                || ! is_array($manifest['schema']['available_migrations'] ?? null)
                || ! is_array($manifest['schema']['migration_checksums'] ?? null)
                || ! is_array($manifest['managed_directories'] ?? null)) {
                throw new RuntimeException('This version 2 backup is missing its schema compatibility information. Create a new backup using the updated Backup & Restore module.');
            }

            $allowedDirectories = array_keys(self::MANAGED_DIRECTORIES);
            foreach ($manifest['managed_directories'] as $directory) {
                if (! is_string($directory) || ! in_array($directory, $allowedDirectories, true)) {
                    throw new RuntimeException('The backup declares an unsupported managed upload directory.');
                }
            }
            if (count($manifest['managed_directories']) !== count(array_unique($manifest['managed_directories']))) {
                throw new RuntimeException('The backup contains duplicate managed-directory declarations.');
            }
        }

        $databaseDump = $manifest['database_dump'];
        $databaseIndex = $zip->locateName('database.sql');
        $databaseStat = $databaseIndex === false ? false : $zip->statIndex($databaseIndex);
        if (($databaseDump['entry'] ?? null) !== 'database.sql'
            || ! is_int($databaseDump['size'] ?? null)
            || $databaseDump['size'] < 1
            || ! $this->isSha256($databaseDump['sha256'] ?? null)
            || ! is_array($databaseStat)
            || (int) ($databaseStat['size'] ?? -1) !== $databaseDump['size']) {
            throw new RuntimeException('The database dump is missing or has invalid metadata.');
        }

        $maxFiles = max(1, (int) config('backup.max_files', 20000));
        if (count($manifest['files']) > $maxFiles) {
            throw new RuntimeException('This backup contains too many files to restore safely.');
        }

        $totalBytes = $databaseDump['size'];
        $seenEntries = [];
        $declaredDirectories = $formatVersion >= 2
            ? $manifest['managed_directories']
            : ['public/images', 'public/uploads', 'storage/app/public'];

        foreach ($manifest['files'] as $file) {
            if (! is_array($file)
                || ! is_string($file['entry'] ?? null)
                || ! is_int($file['size'] ?? null)
                || $file['size'] < 0
                || ! $this->isSha256($file['sha256'] ?? null)) {
                throw new RuntimeException('A file entry in the backup manifest is invalid.');
            }

            $entry = $file['entry'];
            $declaredEntry = false;
            foreach ($declaredDirectories as $directory) {
                if (str_starts_with($entry, 'files/'.$directory.'/')) {
                    $declaredEntry = true;
                    break;
                }
            }
            if (! $declaredEntry || ! $this->isAllowedArchiveFile($entry) || $this->hasUnsafePathSegment(substr($entry, 6))) {
                throw new RuntimeException('The backup contains a file path that is not allowed.');
            }

            if (isset($seenEntries[$entry])) {
                throw new RuntimeException('The backup manifest contains a duplicate file path: '.$entry);
            }
            $seenEntries[$entry] = true;

            $entryIndex = $zip->locateName($entry);
            $entryStat = $entryIndex === false ? false : $zip->statIndex($entryIndex);
            if (! is_array($entryStat) || (int) ($entryStat['size'] ?? -1) !== $file['size']) {
                throw new RuntimeException('A file referenced by the manifest is missing or has an invalid size: '.$entry);
            }

            $totalBytes += $file['size'];
            if ($totalBytes > (int) config('backup.max_uncompressed_bytes', 21474836480)) {
                throw new RuntimeException('This backup is larger than the configured safe restore limit.');
            }
        }

        if ($formatVersion >= 2) {
            foreach (['applied_migrations', 'available_migrations'] as $migrationListKey) {
                foreach ($manifest['schema'][$migrationListKey] as $migration) {
                    if (! is_string($migration) || preg_match('/\\A[A-Za-z0-9_]+\\z/', $migration) !== 1) {
                        throw new RuntimeException('The backup contains an invalid migration name.');
                    }
                }
                if (count($manifest['schema'][$migrationListKey]) !== count(array_unique($manifest['schema'][$migrationListKey]))) {
                    throw new RuntimeException('The backup contains duplicate migration names.');
                }
            }
            foreach ($manifest['schema']['migration_checksums'] as $migration => $checksum) {
                if (! is_string($migration)
                    || preg_match('/\\A[A-Za-z0-9_]+\\z/', $migration) !== 1
                    || ! $this->isSha256($checksum)
                    || ! in_array($migration, $manifest['schema']['available_migrations'], true)) {
                    throw new RuntimeException('The backup contains invalid migration checksum metadata.');
                }
            }
            if (count($manifest['schema']['migration_checksums']) !== count($manifest['schema']['available_migrations'])) {
                throw new RuntimeException('The backup is missing one or more migration file checksums.');
            }

            // Applied migrations may legitimately outlive their source files
            // (for example, when a historical migration was deleted or its
            // schema change was applied from a standalone SQL upgrade script).
            // Verify the warning inventory when present, but do not reject a
            // complete database snapshot solely for that reason.
            $expectedMissing = array_values(array_diff(
                $manifest['schema']['applied_migrations'],
                $manifest['schema']['available_migrations']
            ));
            sort($expectedMissing);
            if (array_key_exists('missing_applied_migrations', $manifest['schema'])) {
                $declaredMissing = $manifest['schema']['missing_applied_migrations'];
                if (! is_array($declaredMissing)) {
                    throw new RuntimeException('The backup missing-migration warning metadata is invalid.');
                }
                foreach ($declaredMissing as $migration) {
                    if (! is_string($migration) || preg_match('/\A[A-Za-z0-9_]+\z/', $migration) !== 1) {
                        throw new RuntimeException('The backup contains an invalid missing migration name.');
                    }
                }
                $declaredMissing = array_values(array_unique($declaredMissing));
                sort($declaredMissing);
                if ($declaredMissing !== $expectedMissing) {
                    throw new RuntimeException('The backup missing-migration warning metadata does not match its applied migration inventory.');
                }
            }
        }
    }

    /** Determine schema compatibility before creating a safety backup or importing SQL. */
    private function preflightRestore(array $manifest, string $sqlPath): array
    {
        $connection = $this->databaseConnection();
        $backupDriver = strtolower((string) ($manifest['database']['driver'] ?? ''));
        if ($backupDriver !== '' && $backupDriver !== strtolower($connection['driver'])) {
            throw new RuntimeException('This backup was created using '.$backupDriver.', but the current application uses '.$connection['driver'].'. Restore was stopped before changing your database.');
        }

        $backupFramework = (string) ($manifest['framework_version'] ?? '');
        $currentFramework = app()->version();
        if ($backupFramework !== '' && version_compare($backupFramework, $currentFramework, '>')) {
            throw new RuntimeException('This backup was created with Laravel '.$backupFramework.', which is newer than the installed Laravel '.$currentFramework.'. Update the application code before restoring this backup.');
        }

        $dumpMigrations = $this->readAppliedMigrationsFromDump($sqlPath);
        $formatVersion = (int) ($manifest['format_version'] ?? 1);
        if ($formatVersion >= 2) {
            $appliedMigrations = array_values(array_unique($manifest['schema']['applied_migrations']));
            sort($appliedMigrations);
            $dumpMigrationsSorted = $dumpMigrations;
            sort($dumpMigrationsSorted);
            if ($appliedMigrations !== $dumpMigrationsSorted) {
                throw new RuntimeException('The migration list in the backup manifest does not match database.sql. The archive may be incomplete or damaged.');
            }
            $backupChecksums = $manifest['schema']['migration_checksums'];
        } else {
            // Version 1 archives are accepted, but their migration state is read
            // from database.sql because old manifests did not record it.
            $appliedMigrations = $dumpMigrations;
            $backupChecksums = [];
        }

        $installedMigrations = $this->migrationFileMap();
        $missingAppliedMigrationFiles = array_values(array_diff($appliedMigrations, array_keys($installedMigrations)));
        sort($missingAppliedMigrationFiles);

        // Do not block a full database restore because an already-applied
        // historical migration file is absent. The SQL dump contains the
        // resulting schema and the migrations table preserves its applied
        // record. Such migrations are never replayed. Return the names as a
        // warning so the administrator knows source recovery is still useful.

        $backupAvailableMigrations = $formatVersion >= 2
            ? $manifest['schema']['available_migrations']
            : [];
        $changedMigrationFiles = [];
        foreach ($backupChecksums as $migration => $expectedChecksum) {
            if (isset($installedMigrations[$migration]) && ! hash_equals($expectedChecksum, $this->migrationFileChecksum($installedMigrations[$migration]))) {
                $changedMigrationFiles[] = $migration;
            }
        }
        if ($changedMigrationFiles !== []) {
            $examples = implode(', ', array_slice($changedMigrationFiles, 0, 5));
            throw new RuntimeException('One or more migration files present when this backup was created have changed in the installed application: '.$examples.'. Restore was stopped because those files should match the schema that created the backup.');
        }

        // Only run migration files introduced after a version 2 backup was
        // created. Do not run older files that were already part of that source
        // release: some Sarana installations applied those schema changes via
        // the legacy SQL upgrade scripts rather than the Laravel migrator.
        // Legacy v1 backups do not record the available-file list, so their
        // migrations are not guessed or automatically replayed.
        $pendingMigrations = $formatVersion >= 2
            ? array_values(array_diff(array_keys($installedMigrations), $backupAvailableMigrations))
            : [];
        sort($pendingMigrations);

        return [
            'applied_migrations' => $appliedMigrations,
            'pending_migrations' => $pendingMigrations,
            'missing_applied_migration_sources' => $missingAppliedMigrationFiles,
            'legacy' => $formatVersion < self::FORMAT_VERSION,
        ];
    }

    /** Read the Laravel migrations table from a mysqldump without loading the full dump into memory. */
    private function readAppliedMigrationsFromDump(string $sqlPath): array
    {
        $handle = fopen($sqlPath, 'rb');
        if ($handle === false) {
            throw new RuntimeException('Could not inspect database.sql for schema compatibility.');
        }

        $hasMigrationsTable = false;
        $collectingInsert = false;
        $statement = '';
        $migrations = [];

        try {
            while (($line = fgets($handle)) !== false) {
                if (preg_match('/^\\s*CREATE TABLE(?: IF NOT EXISTS)?\\s+(?:`migrations`|migrations)(?=\\s|\\()/i', $line) === 1) {
                    $hasMigrationsTable = true;
                }

                if (! $collectingInsert && preg_match('/^\\s*INSERT INTO\\s+(?:`migrations`|migrations)(?=\\s|\\()/i', $line) === 1) {
                    $collectingInsert = true;
                    $statement = $line;
                } elseif ($collectingInsert) {
                    $statement .= $line;
                }

                if ($collectingInsert && str_contains($line, ';')) {
                    $matchCount = preg_match_all("/\\(\\s*\\d+\\s*,\\s*'([^']+)'\\s*,\\s*\\d+\\s*\\)/", $statement, $matches);
                    if ($matchCount === false || $matchCount === 0) {
                        throw new RuntimeException('The migrations table exists in database.sql, but its rows could not be parsed. Restore was cancelled before changing your data.');
                    }
                    foreach ($matches[1] ?? [] as $migration) {
                        $migrations[] = stripcslashes($migration);
                    }
                    $collectingInsert = false;
                    $statement = '';
                }
            }
        } finally {
            fclose($handle);
        }

        if (! $hasMigrationsTable) {
            throw new RuntimeException('This backup does not contain Laravel\'s migrations table. Sarana cannot verify its schema safely, so restore was cancelled before changing your data.');
        }

        if ($collectingInsert) {
            throw new RuntimeException('The migrations table INSERT statement in database.sql is incomplete. Restore was cancelled before changing your data.');
        }

        $migrations = array_values(array_unique($migrations));
        sort($migrations);

        return $migrations;
    }

    /** Resolve the directory set included by a backup. Legacy archives may omit empty directories. */
    private function managedDirectoriesForManifest(array $manifest): array
    {
        if ((int) ($manifest['format_version'] ?? 1) >= 2) {
            return $manifest['managed_directories'];
        }

        $included = [];
        foreach ($manifest['files'] as $file) {
            foreach (array_keys(self::MANAGED_DIRECTORIES) as $directory) {
                if (str_starts_with($file['entry'], 'files/'.$directory.'/')) {
                    $included[$directory] = true;
                }
            }
        }

        // Old v1 archives had no explicit empty-directory inventory. Do not
        // erase current directories that the old archive could not represent.
        return array_keys($included);
    }

    /** Run only migration files introduced after the selected backup was created. */
    private function applyPendingMigrations(array $pendingMigrations): array
    {
        if ($pendingMigrations === []) {
            return [];
        }

        $installedMigrations = $this->migrationFileMap();
        $migrationPaths = [];
        foreach ($pendingMigrations as $migration) {
            if (! isset($installedMigrations[$migration])) {
                throw new RuntimeException('A migration introduced after this backup is missing from the installed application: '.$migration.'. The restore will be rolled back automatically.');
            }
            $migrationPaths[] = $installedMigrations[$migration];
        }

        // Call Laravel's Migrator with the exact file list. Do not invoke the
        // global `migrate` command here: older Sarana installations may have
        // run legacy SQL upgrades outside the migrations repository, and a
        // global migrate could replay those historical create-table files.
        DB::purge();
        try {
            app('migrator')->run($migrationPaths, ['pretend' => false, 'step' => false]);
        } catch (Throwable $exception) {
            throw new RuntimeException('Laravel could not apply the migration files added after this backup. The restore will be rolled back automatically. '.$exception->getMessage(), previous: $exception);
        } finally {
            DB::purge();
        }

        $appliedAfterMigration = DB::table('migrations')->pluck('migration')->map(fn ($name) => (string) $name)->all();
        $stillPending = array_values(array_diff($pendingMigrations, $appliedAfterMigration));
        if ($stillPending !== []) {
            throw new RuntimeException('Laravel finished the selected migrations but these records are still missing: '.implode(', ', $stillPending).'. The restore will be rolled back automatically.');
        }

        return $pendingMigrations;
    }

    /** Re-import the database from the pre-restore archive after a failed restore. */
    private function restoreDatabaseFromSafetyArchive(string $archivePath, string $stageDirectory): void
    {
        $safetyZip = new ZipArchive();
        if ($safetyZip->open($archivePath) !== true) {
            throw new RuntimeException('The pre-restore safety archive could not be opened.');
        }

        $rollbackSqlPath = $stageDirectory.DIRECTORY_SEPARATOR.'safety-database.sql';
        try {
            $manifestContent = $safetyZip->getFromName('manifest.json');
            if (! is_string($manifestContent)) {
                throw new RuntimeException('The pre-restore safety archive has no manifest.');
            }
            $manifest = json_decode($manifestContent, true, 512, JSON_THROW_ON_ERROR);
            $this->validateManifest($manifest, $safetyZip);
            $this->extractAndVerifyDatabase($safetyZip, $manifest, $rollbackSqlPath);

            DB::disconnect();
            $this->importDatabase($rollbackSqlPath);
            DB::purge();
        } finally {
            $safetyZip->close();
            if (is_file($rollbackSqlPath)) {
                @unlink($rollbackSqlPath);
            }
        }
    }

    private function extractAndVerifyDatabase(ZipArchive $zip, array $manifest, string $sqlPath): void
    {
        $metadata = $manifest['database_dump'];
        $stream = $zip->getStream('database.sql');
        if ($stream === false) {
            throw new RuntimeException('Could not read database.sql from the ZIP archive.');
        }

        $hash = hash_init('sha256');
        $written = 0;
        $output = fopen($sqlPath, 'wb');
        if ($output === false) {
            fclose($stream);
            throw new RuntimeException('Could not prepare a temporary SQL file for restore.');
        }

        try {
            while (! feof($stream)) {
                $chunk = fread($stream, 1024 * 1024);
                if ($chunk === false) {
                    throw new RuntimeException('The database dump could not be read completely.');
                }
                if ($chunk === '') {
                    continue;
                }
                $written += strlen($chunk);
                if ($written > $metadata['size']) {
                    throw new RuntimeException('The database dump exceeds its declared size.');
                }
                hash_update($hash, $chunk);
                if (fwrite($output, $chunk) !== strlen($chunk)) {
                    throw new RuntimeException('Could not write the temporary SQL dump to disk.');
                }
            }
        } finally {
            fclose($stream);
            fclose($output);
        }

        if ($written !== $metadata['size'] || ! hash_equals($metadata['sha256'], hash_final($hash))) {
            throw new RuntimeException('The database dump failed its integrity check. Restore was cancelled.');
        }
    }

    private function stageAndVerifyFiles(ZipArchive $zip, array $manifest, string $stageDirectory, array $managedDirectories): void
    {
        foreach ($managedDirectories as $managedDirectory) {
            File::ensureDirectoryExists($stageDirectory.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $managedDirectory));
        }

        foreach ($manifest['files'] as $file) {
            $entry = $file['entry'];
            $relativePath = substr($entry, strlen('files/'));
            $destination = $stageDirectory.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
            File::ensureDirectoryExists(dirname($destination));

            $stream = $zip->getStream($entry);
            if ($stream === false) {
                throw new RuntimeException('Could not read an uploaded application file: '.$entry);
            }

            $output = fopen($destination, 'wb');
            if ($output === false) {
                fclose($stream);
                throw new RuntimeException('Could not stage an uploaded application file: '.$entry);
            }

            $hash = hash_init('sha256');
            $written = 0;
            try {
                while (! feof($stream)) {
                    $chunk = fread($stream, 1024 * 1024);
                    if ($chunk === false) {
                        throw new RuntimeException('Could not read an uploaded file completely: '.$entry);
                    }
                    if ($chunk === '') {
                        continue;
                    }
                    $written += strlen($chunk);
                    if ($written > $file['size']) {
                        throw new RuntimeException('An application file exceeds its declared size: '.$entry);
                    }
                    hash_update($hash, $chunk);
                    if (fwrite($output, $chunk) !== strlen($chunk)) {
                        throw new RuntimeException('Could not stage an uploaded file: '.$entry);
                    }
                }
            } finally {
                fclose($stream);
                fclose($output);
            }

            if ($written !== $file['size'] || ! hash_equals($file['sha256'], hash_final($hash))) {
                throw new RuntimeException('An application file failed its integrity check: '.$entry);
            }
        }
    }

    /** Refuse unsafe upload targets before any database import begins. */
    private function assertManagedDirectoryTargetsSafe(array $managedDirectories): void
    {
        foreach ($managedDirectories as $relativeDirectory) {
            $sourceDirectory = self::MANAGED_DIRECTORIES[$relativeDirectory] ?? null;
            if ($sourceDirectory === null) {
                throw new RuntimeException('The backup requested an unknown managed upload directory: '.$relativeDirectory);
            }

            $target = base_path($sourceDirectory);
            if (is_link($target)) {
                throw new RuntimeException('A managed upload directory is a symbolic link and cannot be safely replaced: '.$sourceDirectory.'. Restore was stopped before changing the database.');
            }
        }
    }

    /** Swap the application data folders only after the database import succeeds. */
    private function replaceManagedDirectories(string $stageDirectory, array $managedDirectories): void
    {
        $swapId = (string) Str::uuid();
        $swaps = [];

        try {
            foreach ($managedDirectories as $relativeDirectory) {
                $sourceDirectory = self::MANAGED_DIRECTORIES[$relativeDirectory] ?? null;
                if ($sourceDirectory === null) {
                    throw new RuntimeException('The backup requested an unknown managed upload directory: '.$relativeDirectory);
                }

                $staged = $stageDirectory.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $relativeDirectory);
                $target = base_path($sourceDirectory);
                File::ensureDirectoryExists(dirname($target));
                $old = $target.'.pre_restore_'.$swapId;
                $hadOriginal = file_exists($target) || is_link($target);

                if (is_link($target)) {
                    throw new RuntimeException('A managed upload directory is a symbolic link and cannot be safely replaced: '.$sourceDirectory);
                }

                if ($hadOriginal && ! @rename($target, $old)) {
                    throw new RuntimeException('Could not move the current upload directory out of the way: '.$sourceDirectory);
                }

                $swaps[] = ['target' => $target, 'old' => $old, 'had_original' => $hadOriginal, 'installed' => false];
                if (! @rename($staged, $target)) {
                    throw new RuntimeException('Could not install restored files into: '.$sourceDirectory);
                }
                $swaps[count($swaps) - 1]['installed'] = true;
            }
        } catch (Throwable $exception) {
            foreach (array_reverse($swaps) as $swap) {
                if ($swap['installed'] && (is_dir($swap['target']) || is_file($swap['target']))) {
                    File::deleteDirectory($swap['target']);
                    if (is_file($swap['target'])) {
                        @unlink($swap['target']);
                    }
                }
                if ($swap['had_original'] && (is_dir($swap['old']) || is_file($swap['old']))) {
                    @rename($swap['old'], $swap['target']);
                }
            }

            throw $exception;
        }

        foreach ($swaps as $swap) {
            if ($swap['had_original']) {
                File::deleteDirectory($swap['old']);
                if (is_file($swap['old'])) {
                    @unlink($swap['old']);
                }
            }
        }
    }

    private function describeBackup(string $path): array
    {
        $createdAt = date(DATE_ATOM, (int) filemtime($path));
        $type = 'unknown';
        $fileCount = null;
        $database = null;
        $status = 'Archive found';
        $formatVersion = null;
        $frameworkVersion = null;
        $migrationCount = null;
        $missingMigrationNames = [];
        $purchaseReceiptCount = null;

        $zip = new ZipArchive();
        if ($zip->open($path) === true) {
            $content = $zip->getFromName('manifest.json');
            if (is_string($content)) {
                $manifest = json_decode($content, true);
                if (is_array($manifest) && ($manifest['format'] ?? null) === 'sarana-coffee-backup') {
                    $createdAt = (string) ($manifest['created_at'] ?? $createdAt);
                    $type = (string) ($manifest['type'] ?? $type);
                    $fileCount = count($manifest['files'] ?? []);
                    $database = (string) ($manifest['database']['name'] ?? '');
                    $formatVersion = (int) ($manifest['format_version'] ?? 1);
                    $frameworkVersion = (string) ($manifest['framework_version'] ?? '');
                    $migrationCount = is_array($manifest['schema']['applied_migrations'] ?? null)
                        ? count($manifest['schema']['applied_migrations'])
                        : null;
                    if (is_array($manifest['schema']['missing_applied_migrations'] ?? null)) {
                        $missingMigrationNames = $manifest['schema']['missing_applied_migrations'];
                    } elseif (is_array($manifest['schema']['applied_migrations'] ?? null)
                        && is_array($manifest['schema']['available_migrations'] ?? null)) {
                        $missingMigrationNames = array_values(array_diff(
                            $manifest['schema']['applied_migrations'],
                            $manifest['schema']['available_migrations']
                        ));
                    }
                    $purchaseReceiptCount = count(array_filter(
                        $manifest['files'] ?? [],
                        fn (array $file) => str_starts_with((string) ($file['entry'] ?? ''), 'files/storage/app/private/purchase-receipts/')
                    ));
                    $status = $missingMigrationNames === [] ? 'Ready' : 'Ready with warning';
                }
            }
            $zip->close();
        }

        return [
            'filename' => basename($path),
            'created_at' => $createdAt,
            'type' => $type,
            'size' => (int) filesize($path),
            'file_count' => $fileCount,
            'database' => $database,
            'status' => $status,
            'format_version' => $formatVersion,
            'framework_version' => $frameworkVersion,
            'migration_count' => $migrationCount,
            'missing_migration_count' => count($missingMigrationNames),
            'missing_migration_names' => $missingMigrationNames,
            'purchase_receipt_count' => $purchaseReceiptCount,
        ];
    }

    private function safeType(string $type): string
    {
        $type = Str::of($type)->lower()->replaceMatches('/[^a-z0-9_-]/', '_')->substr(0, 24)->toString();

        return $type !== '' ? $type : 'manual';
    }

    private function assertSafeFilename(string $filename): void
    {
        abort_unless(
            preg_match('/\Acoffee_backup_[A-Za-z0-9._-]+\.zip\z/', $filename) === 1,
            404,
            'Backup file not found.'
        );
    }

    private function backupRoot(): string
    {
        $relative = trim((string) config('backup.directory', 'backups'), '/\\');
        if ($relative === '' || $this->hasUnsafePathSegment(str_replace('\\', '/', $relative))) {
            throw new RuntimeException('BACKUP_DIRECTORY must be a relative folder inside storage/app/private.');
        }

        return storage_path('app/private/'.str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relative));
    }

    private function ensureBackupDirectory(): void
    {
        File::ensureDirectoryExists($this->backupRoot());
        @chmod($this->backupRoot(), 0700);
    }

    private function ensureZipExtension(): void
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('The PHP ZIP extension is not enabled. Enable extension=zip in php.ini, then restart PHP/Apache.');
        }
    }

    private function isAllowedArchiveFile(string $entry): bool
    {
        foreach (array_keys(self::MANAGED_DIRECTORIES) as $directory) {
            if (str_starts_with($entry, 'files/'.$directory.'/')) {
                return true;
            }
        }

        return false;
    }

    private function hasUnsafePathSegment(string $path): bool
    {
        if ($path === '' || preg_match('/[\x00-\x1F<>:"|?*]/', $path) === 1 || str_contains($path, '\\') || str_starts_with($path, '/')) {
            return true;
        }

        foreach (explode('/', $path) as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..') {
                return true;
            }
        }

        return false;
    }

    /** Hash migration source while normalizing Windows/Linux line endings. */
    private function migrationFileChecksum(string $path): string
    {
        $contents = file_get_contents($path);
        if (! is_string($contents)) {
            throw new RuntimeException('Could not read migration source file: '.basename($path));
        }

        return hash('sha256', str_replace(["\r\n", "\r"], "\n", $contents));
    }

    private function sha256File(string $path): string
    {
        $hash = hash_file('sha256', $path);
        if (! is_string($hash)) {
            throw new RuntimeException('Could not calculate a SHA-256 checksum for: '.basename($path));
        }

        return $hash;
    }

    private function isSha256(mixed $value): bool
    {
        return is_string($value) && preg_match('/\A[a-f0-9]{64}\z/i', $value) === 1;
    }
}

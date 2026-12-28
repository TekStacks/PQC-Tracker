<?php

namespace App\Support\Backup;

use Carbon\CarbonImmutable;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Passport\Passport;
use PDO;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use SplFileInfo;
use Throwable;

/**
 * Takes, prunes and restores the encrypted backups in the backup directory. A backup holds an online copy of the
 * SQLite database, the files on the local disk and the Passport keys; never the environment file.
 */
class Backups
{
    private const NAME = '/^tracker-(\d{8}-\d{6})\.bak$/';

    private const KEYS = ['oauth-private.key', 'oauth-public.key'];

    /** Staging and replaced entries in a restored directory start with this, and a backup skips them. */
    private const WORK_PREFIX = '.restore-';

    public function __construct(private Filesystem $files) {}

    /**
     * Writes a new backup and returns its path. The archive is written under a hidden partial name and renamed once
     * whole, so the directory never holds a backup that looks good and is not.
     *
     * @throws RuntimeException when the backup directory, passphrase or database is not usable
     */
    public function take(): string
    {
        $directory = $this->directory();
        $passphrase = $this->passphrase();
        $this->databasePath();

        $name = 'tracker-'.CarbonImmutable::now('UTC')->format('Ymd-His').'.bak';
        $target = "{$directory}/{$name}";
        $partial = "{$directory}/.{$name}.partial";
        if (file_exists($target)) {
            throw new RuntimeException("{$target} already exists.");
        }

        $staging = storage_path('framework/'.self::WORK_PREFIX.bin2hex(random_bytes(8)));
        $this->files->ensureDirectoryExists($staging, 0700);

        try {
            // VACUUM INTO reads in one transaction, so the copy is consistent while the app keeps writing.
            DB::statement('VACUUM INTO ?', ["{$staging}/database.sqlite"]);

            $entries = ['database.sqlite' => "{$staging}/database.sqlite"];
            foreach ($this->storedFiles() as $relative => $path) {
                $entries["files/{$relative}"] = $path;
            }
            foreach (self::KEYS as $key) {
                if (is_file(Passport::keyPath($key))) {
                    $entries["keys/{$key}"] = Passport::keyPath($key);
                }
            }

            BackupArchive::write($partial, $passphrase, $entries);
            if (! rename($partial, $target)) {
                throw new RuntimeException("Cannot rename {$partial}.");
            }
        } finally {
            $this->files->deleteDirectory($staging);
            if (file_exists($partial)) {
                unlink($partial);
            }
        }

        return $target;
    }

    /**
     * Deletes the backups older than the days kept, by the time in their names, and never the newest. Other files in
     * the directory are left alone.
     *
     * @return int the number deleted
     */
    public function prune(): int
    {
        $directory = $this->directory();
        $cutoff = CarbonImmutable::now('UTC')->subDays((int) config('backup.keep_days'));

        $backups = [];
        foreach (scandir($directory) ?: [] as $entry) {
            if (preg_match(self::NAME, $entry, $match)) {
                $backups[$entry] = CarbonImmutable::createFromFormat('Ymd-His', $match[1], 'UTC');
            }
        }
        ksort($backups);
        array_pop($backups);

        $deleted = 0;
        foreach ($backups as $entry => $takenAt) {
            if ($takenAt instanceof CarbonImmutable && $takenAt->lessThan($cutoff) && unlink("{$directory}/{$entry}")) {
                $deleted++;
            }
        }

        return $deleted;
    }

    /**
     * Restores a backup over the database, the local disk and the Passport keys. Everything is decrypted and checked
     * into staging next to its destination before anything live is touched; the swap is then a list of renames, undone
     * in reverse if one fails.
     *
     * @param  string  $backup  a path, or the name of a file in the backup directory
     *
     * @throws BackupUnreadable when the backup does not decrypt or is incomplete
     * @throws RuntimeException when the backup is missing or the swap fails
     */
    public function restore(string $backup): void
    {
        $source = is_file($backup) ? $backup : $this->directory().'/'.basename($backup);
        if (! is_file($source)) {
            throw new RuntimeException("No backup at {$source}.");
        }
        $passphrase = $this->passphrase();
        $database = $this->databasePath(mustExist: false);
        $root = $this->filesRoot();
        $token = self::WORK_PREFIX.bin2hex(random_bytes(8));

        $stagedDatabase = dirname($database)."/{$token}.sqlite";
        $stagedFiles = "{$root}/{$token}";
        $stagedKeys = array_combine(self::KEYS, array_map(fn (string $key): string => Passport::keyPath("{$token}-{$key}"), self::KEYS));

        $cleanup = function () use ($stagedDatabase, $stagedFiles, $stagedKeys): void {
            $this->files->delete([$stagedDatabase, ...array_values($stagedKeys)]);
            $this->files->deleteDirectory($stagedFiles);
        };

        try {
            $this->files->ensureDirectoryExists($stagedFiles, 0700);
            $keys = $this->stage($source, $passphrase, $stagedDatabase, $stagedFiles, $stagedKeys);
            $this->swap($database, $root, $stagedDatabase, $stagedFiles, array_intersect_key($stagedKeys, array_flip($keys)));
        } finally {
            $cleanup();
        }
    }

    /**
     * Decrypts the whole backup into the staging paths and checks the staged database.
     *
     * @param  array<string, string>  $stagedKeys  key file name => its staging path
     * @return list<string> the key file names the backup holds
     *
     * @throws BackupUnreadable when the backup does not decrypt, is incomplete or names a path it may not
     */
    private function stage(string $source, string $passphrase, string $stagedDatabase, string $stagedFiles, array $stagedKeys): array
    {
        $names = BackupArchive::read($source, $passphrase, function (string $name) use ($stagedDatabase, $stagedFiles, $stagedKeys) {
            $key = str_starts_with($name, 'keys/') ? substr($name, 5) : null;
            $path = match (true) {
                $name === 'database.sqlite' => $stagedDatabase,
                str_starts_with($name, 'files/') => $stagedFiles.'/'.$this->safeRelative(substr($name, 6)),
                $key !== null && isset($stagedKeys[$key]) => $stagedKeys[$key],
                default => throw BackupUnreadable::damaged(),
            };
            $this->files->ensureDirectoryExists(dirname($path), 0700);
            $stream = fopen($path, 'xb') ?: throw new RuntimeException("Cannot write {$path}.");
            // Passport refuses a key that others can read, and the signing key must stay private.
            if ($key !== null && ! chmod($path, 0600)) {
                throw new RuntimeException("Cannot protect {$path}.");
            }

            return $stream;
        });

        if (! in_array('database.sqlite', $names, true) || ! $this->intact($stagedDatabase)) {
            throw BackupUnreadable::damaged();
        }

        return array_values(array_map(fn (string $name): string => substr($name, 5), array_filter($names, fn (string $name): bool => str_starts_with($name, 'keys/'))));
    }

    /**
     * Moves every live entry aside and every staged one in, by renames undone in reverse if one fails. What moved
     * aside is deleted once the swap is whole or fully undone, and kept when it could not all be put back.
     *
     * @param  array<string, string>  $stagedKeys  key file name => its staging path, for the keys the backup holds
     *
     * @throws RuntimeException when a rename fails
     */
    private function swap(string $database, string $root, string $stagedDatabase, string $stagedFiles, array $stagedKeys): void
    {
        $aside = "{$stagedFiles}.old";
        $moves = [];
        foreach ($this->entriesOf($root) as $entry) {
            $moves[] = ["{$root}/{$entry}", "{$aside}/{$entry}"];
        }
        foreach ($this->entriesOf($stagedFiles) as $entry) {
            $moves[] = ["{$stagedFiles}/{$entry}", "{$root}/{$entry}"];
        }
        foreach ($stagedKeys as $key => $staged) {
            if (is_file(Passport::keyPath($key))) {
                $moves[] = [Passport::keyPath($key), "{$staged}.old"];
            }
            $moves[] = [$staged, Passport::keyPath($key)];
        }
        foreach (['', '-wal', '-shm', '-journal'] as $suffix) {
            if (file_exists($database.$suffix)) {
                $moves[] = [$database.$suffix, "{$stagedDatabase}.old{$suffix}"];
            }
        }
        $moves[] = [$stagedDatabase, $database];

        DB::disconnect();
        $this->files->ensureDirectoryExists($aside, 0700);
        $done = [];

        try {
            foreach ($moves as [$from, $to]) {
                if (! @rename($from, $to)) {
                    throw new RuntimeException("Cannot move {$from} to {$to}.");
                }
                $done[] = [$from, $to];
            }
        } catch (Throwable $e) {
            $putBack = true;
            foreach (array_reverse($done) as [$from, $to]) {
                $putBack = @rename($to, $from) && $putBack;
            }
            if (! $putBack) {
                throw new RuntimeException($e->getMessage()." Not everything could be put back; the replaced files are kept in {$aside} and beside the database and keys as .old.", previous: $e);
            }
            $this->files->deleteDirectory($aside);

            throw $e;
        }

        $this->files->deleteDirectory($aside);

        $this->files->delete(array_merge(
            glob("{$stagedDatabase}.old*") ?: [],
            array_map(fn (string $staged): string => "{$staged}.old", array_values($stagedKeys)),
        ));
    }

    private function directory(): string
    {
        $directory = rtrim((string) config('backup.path'), '/');
        if ($directory === '' || ! is_dir($directory)) {
            throw new RuntimeException("The backup directory {$directory} does not exist.");
        }

        return $directory;
    }

    private function passphrase(): string
    {
        $passphrase = (string) config('backup.passphrase');
        if ($passphrase === '') {
            throw new RuntimeException('No backup passphrase is set.');
        }

        return $passphrase;
    }

    /**
     * The path of the SQLite database file.
     *
     * @param  bool  $mustExist  false for a restore, which recreates a lost database
     *
     * @throws RuntimeException when the database is not SQLite in a file, or the file or its directory is missing
     */
    private function databasePath(bool $mustExist = true): string
    {
        $connection = DB::connection();
        $path = (string) $connection->getConfig('database');
        if ($connection->getDriverName() !== 'sqlite' || in_array($path, ['', ':memory:'], true)
            || ! ($mustExist ? is_file($path) : is_dir(dirname($path)))) {
            throw new RuntimeException('Only a SQLite database in a file can be backed up or restored.');
        }

        return $path;
    }

    private function filesRoot(): string
    {
        return rtrim(Storage::disk('local')->path(''), '/');
    }

    /**
     * Every file on the local disk, by its path relative to the disk's root, without restore work directories.
     *
     * @return array<string, string>
     */
    private function storedFiles(): array
    {
        $root = $this->filesRoot();
        if (! is_dir($root)) {
            return [];
        }

        $files = [];
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, RecursiveDirectoryIterator::SKIP_DOTS));
        foreach ($iterator as $file) {
            /** @var SplFileInfo $file */
            $relative = substr($file->getPathname(), strlen($root) + 1);
            if ($file->isFile() && ! str_starts_with($relative, self::WORK_PREFIX)) {
                $files[$relative] = $file->getPathname();
            }
        }
        ksort($files);

        return $files;
    }

    /**
     * The entries directly in a directory, without restore work directories.
     *
     * @return list<string>
     */
    private function entriesOf(string $directory): array
    {
        return array_values(array_filter(
            scandir($directory) ?: [],
            fn (string $entry): bool => ! in_array($entry, ['.', '..'], true) && ! str_starts_with($entry, self::WORK_PREFIX),
        ));
    }

    /**
     * A relative path from an archive, refused when it could reach outside the directory it is restored into.
     *
     * @throws BackupUnreadable when the path is empty, absolute, or has an empty, dot or dot dot part
     */
    private function safeRelative(string $relative): string
    {
        $parts = explode('/', $relative);
        foreach ($parts as $part) {
            if (in_array($part, ['', '.', '..'], true) || str_contains($part, "\0") || str_contains($part, '\\')) {
                throw BackupUnreadable::damaged();
            }
        }
        if (str_starts_with($parts[0], self::WORK_PREFIX)) {
            throw BackupUnreadable::damaged();
        }

        return $relative;
    }

    /**
     * Whether a SQLite file passes its own integrity check.
     */
    private function intact(string $path): bool
    {
        try {
            $pdo = new PDO("sqlite:{$path}", options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

            return $pdo->query('PRAGMA integrity_check')->fetchColumn() === 'ok';
        } catch (Throwable) {
            return false;
        }
    }
}

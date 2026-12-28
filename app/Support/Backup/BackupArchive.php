<?php

namespace App\Support\Backup;

use Closure;
use RuntimeException;

/**
 * Writes and reads an encrypted backup archive: a list of named files in one stream, encrypted with a key derived
 * from a passphrase.
 *
 * The file is a header (magic, Argon2id salt and limits, secretstream header) followed by XChaCha20-Poly1305
 * secretstream chunks. The header is the additional data of every chunk, and the last chunk carries the final tag, so
 * a changed, truncated or extended file fails to read. Inside the stream each file is its name length, name, size and
 * bytes, and an empty name ends the list.
 */
final class BackupArchive
{
    private const MAGIC = 'CCCUBAK1';

    private const CHUNK = 65536;

    private const OPSLIMIT = 3;

    private const MEMLIMIT = 64 * 1024 * 1024;

    /** Limits read back from a header are capped, so a forged header cannot make the key derivation exhaust memory. */
    private const MAX_OPSLIMIT = 10;

    private const MAX_MEMLIMIT = 1024 * 1024 * 1024;

    /**
     * Writes the files given to a new archive at the target path.
     *
     * @param  array<string, string>  $entries  archive name => path of the file to store
     *
     * @throws RuntimeException when the target exists, a file cannot be read or written, or a file changes size
     */
    public static function write(string $target, string $passphrase, array $entries): void
    {
        $out = @fopen($target, 'xb');
        if ($out === false) {
            throw new RuntimeException("Cannot create {$target}.");
        }

        try {
            $salt = random_bytes(SODIUM_CRYPTO_PWHASH_SALTBYTES);
            $params = self::MAGIC.$salt.pack('NN', self::OPSLIMIT, self::MEMLIMIT);
            $key = self::key($passphrase, $salt, self::OPSLIMIT, self::MEMLIMIT);
            [$state, $header] = sodium_crypto_secretstream_xchacha20poly1305_init_push($key);
            sodium_memzero($key);
            self::put($out, $params.$header);

            $buffer = '';
            $push = function (string $data) use (&$buffer, &$state, $out, $params): void {
                $buffer .= $data;
                while (strlen($buffer) > self::CHUNK) {
                    self::put($out, sodium_crypto_secretstream_xchacha20poly1305_push($state, substr($buffer, 0, self::CHUNK), $params));
                    $buffer = substr($buffer, self::CHUNK);
                }
            };

            foreach ($entries as $name => $path) {
                $in = @fopen($path, 'rb');
                if ($in === false) {
                    throw new RuntimeException("Cannot read {$path}.");
                }
                $size = (int) filesize($path);
                $push(pack('n', strlen($name)).$name.pack('J', $size));
                $written = 0;
                while (! feof($in)) {
                    $bytes = (string) fread($in, 1024 * 1024);
                    $written += strlen($bytes);
                    $push($bytes);
                }
                fclose($in);
                if ($written !== $size) {
                    throw new RuntimeException("{$path} changed while it was backed up.");
                }
            }
            $push(pack('n', 0));

            self::put($out, sodium_crypto_secretstream_xchacha20poly1305_push($state, $buffer, $params, SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL));
        } finally {
            fclose($out);
        }
    }

    /**
     * Reads an archive, writing each file it holds to the stream the callback opens for its name. A file is only
     * known to be whole once this returns: on a throw, what was written so far is to be discarded.
     *
     * @param  Closure(string): resource  $open  opens a writable stream for an archive name, or throws to refuse it
     * @return list<string> the names read, in order
     *
     * @throws BackupUnreadable when the passphrase is wrong or the file is damaged or incomplete
     */
    public static function read(string $source, string $passphrase, Closure $open): array
    {
        $in = @fopen($source, 'rb');
        if ($in === false) {
            throw new BackupUnreadable("Cannot open {$source}.");
        }

        try {
            $params = (string) fread($in, strlen(self::MAGIC) + SODIUM_CRYPTO_PWHASH_SALTBYTES + 8);
            $header = (string) fread($in, SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_HEADERBYTES);
            if (strlen($header) !== SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_HEADERBYTES || ! str_starts_with($params, self::MAGIC)) {
                throw BackupUnreadable::damaged();
            }
            $salt = substr($params, strlen(self::MAGIC), SODIUM_CRYPTO_PWHASH_SALTBYTES);
            ['ops' => $ops, 'mem' => $mem] = unpack('Nops/Nmem', substr($params, -8));
            if ($ops < SODIUM_CRYPTO_PWHASH_OPSLIMIT_INTERACTIVE || $ops > self::MAX_OPSLIMIT
                || $mem < SODIUM_CRYPTO_PWHASH_MEMLIMIT_INTERACTIVE || $mem > self::MAX_MEMLIMIT) {
                throw BackupUnreadable::damaged();
            }

            $key = self::key($passphrase, $salt, $ops, $mem);
            $state = sodium_crypto_secretstream_xchacha20poly1305_init_pull($header, $key);
            sodium_memzero($key);

            $parser = new BackupEntryParser($open);
            $final = false;
            while (! $final) {
                $chunk = (string) fread($in, self::CHUNK + SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_ABYTES);
                $result = $chunk === '' ? false : sodium_crypto_secretstream_xchacha20poly1305_pull($state, $chunk, $params);
                if ($result === false) {
                    throw BackupUnreadable::damaged();
                }
                [$plain, $tag] = $result;
                $final = $tag === SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL;
                $parser->feed($plain);
            }

            if (fread($in, 1) !== '' || ! $parser->finished()) {
                throw BackupUnreadable::damaged();
            }

            return $parser->names();
        } finally {
            fclose($in);
        }
    }

    private static function key(string $passphrase, string $salt, int $ops, int $mem): string
    {
        return sodium_crypto_pwhash(SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_KEYBYTES, $passphrase, $salt, $ops, $mem, SODIUM_CRYPTO_PWHASH_ALG_ARGON2ID13);
    }

    /**
     * @param  resource  $out
     */
    private static function put($out, string $bytes): void
    {
        if (fwrite($out, $bytes) !== strlen($bytes)) {
            throw new RuntimeException('Cannot write the backup.');
        }
    }
}

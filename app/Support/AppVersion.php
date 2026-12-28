<?php

namespace App\Support;

/**
 * The running PQC Tracker's version, read from the VERSION file at the repo root that each release writes.
 */
final readonly class AppVersion
{
    public const RELEASES_URL = 'https://github.com/TekStacks/PQC-Tracker/releases/tag/';

    /**
     * @param  string|null  $version  a plain X.Y.Z, or null for an unstamped build
     */
    public function __construct(public ?string $version) {}

    /**
     * This version's release page, or null for an unstamped build. Release tags are v-prefixed.
     */
    public function releaseUrl(): ?string
    {
        return $this->version === null ? null : self::RELEASES_URL.'v'.$this->version;
    }

    /**
     * The version in a VERSION file: one plain X.Y.Z, surrounding whitespace ignored. A missing file or anything else
     * in it gives an unstamped build.
     */
    public static function fromFile(string $path): self
    {
        $version = is_readable($path) ? trim((string) file_get_contents($path)) : '';

        return new self(preg_match('/^\d+\.\d+\.\d+$/', $version) ? $version : null);
    }
}

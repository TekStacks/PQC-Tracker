<?php

namespace App\Support;

use App\Models\BrandingSettings;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

/**
 * The organization's logo, in four slots: wide and square, each for light and dark backgrounds. A slot with no logo of
 * its own shows the first of its fallbacks that has one, and with none the stock mark shows. Uploads are kept on the
 * private disk as PNG files and served by the app.
 */
final class Logo
{
    /** The folder on the private disk the logos are kept in. */
    public const string FOLDER = 'branding';

    /**
     * Each slot, as the Branding tab names it.
     *
     * @var array<string, string>
     */
    public const array SLOTS = [
        'wide_light' => 'wide on light',
        'wide_dark' => 'wide on dark',
        'square_light' => 'square on light',
        'square_dark' => 'square on dark',
    ];

    /**
     * What each slot shows when it has no logo of its own, in order.
     *
     * @var array<string, list<string>>
     */
    public const array FALLBACKS = [
        'wide_light' => [],
        'wide_dark' => ['wide_light'],
        'square_light' => ['wide_light'],
        'square_dark' => ['square_light', 'wide_dark', 'wide_light'],
    ];

    /**
     * The slot's own stored file on the private disk, without falling back, or null when it has none.
     *
     * @throws InvalidArgumentException for a slot that does not exist
     */
    public static function path(string $slot): ?string
    {
        self::check($slot);
        $path = BrandingSettings::current()?->logos[$slot] ?? null;

        return is_string($path) && Storage::disk('local')->exists($path) ? $path : null;
    }

    /**
     * The slot whose logo a slot shows: its own, or the first of its fallbacks with one; null for the stock mark.
     */
    public static function resolve(string $slot): ?string
    {
        foreach ([$slot, ...self::FALLBACKS[self::check($slot)]] as $candidate) {
            if (self::path($candidate) !== null) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * The address of what a slot shows, the fallback's own address when it falls back, or null for the stock mark.
     */
    public static function url(string $slot): ?string
    {
        $shown = self::resolve($slot);

        return $shown === null ? null : self::ownUrl($shown);
    }

    /**
     * The slot's own address, without falling back, or null when it has no logo. The address changes with each upload,
     * so a browser never keeps showing a replaced logo.
     */
    public static function ownUrl(string $slot): ?string
    {
        $path = self::path($slot);

        return $path === null ? null : route('branding.logo', ['slot' => $slot, 'v' => substr(sha1($path), 0, 8)]);
    }

    /**
     * What a slot shows, fitted inside a box with its proportions kept, for places such as mail that need exact sizes.
     *
     * @return array{url: string, width: int, height: int}|null null for the stock mark
     */
    public static function fit(string $slot, int $maxWidth, int $maxHeight): ?array
    {
        $shown = self::resolve($slot);
        if ($shown === null) {
            return null;
        }

        [$width, $height] = getimagesizefromstring((string) Storage::disk('local')->get((string) self::path($shown))) ?: [$maxWidth, $maxHeight];
        $scale = min($maxWidth / $width, $maxHeight / $height);

        return [
            'url' => (string) self::ownUrl($shown),
            'width' => max(1, (int) round($width * $scale)),
            'height' => max(1, (int) round($height * $scale)),
        ];
    }

    /**
     * @throws InvalidArgumentException for a slot that does not exist
     */
    public static function check(string $slot): string
    {
        return isset(self::SLOTS[$slot]) ? $slot : throw new InvalidArgumentException("No logo slot {$slot}.");
    }
}

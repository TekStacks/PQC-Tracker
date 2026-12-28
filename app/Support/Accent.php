<?php

namespace App\Support;

use App\Models\BrandingSettings;

/**
 * The organization's accent color, as an Admin saved it on the Branding tab, and the brand shades worked out from it.
 * Each shade mixes the color with white or black in OKLab. A color whose shades would leave buttons, links or
 * highlights unreadable in light or dark is made lighter or darker, and less vivid when that is not enough, until they
 * read.
 */
final class Accent
{
    /** The stock blue, shown while no accent color is saved. */
    public const string STOCK = '#059ac4';

    /** A saved color: # and six lowercase hex digits. */
    public const string PATTERN = '/^#[0-9a-f]{6}$/';

    /**
     * How much of the color each shade keeps, and what it is mixed with for the rest.
     *
     * @var array<int, array{float, string}>
     */
    private const array MIX = [
        50 => [0.08, 'white'], 100 => [0.14, 'white'], 200 => [0.27, 'white'], 300 => [0.44, 'white'],
        400 => [0.67, 'white'], 500 => [0.85, 'white'], 600 => [1.0, 'white'], 700 => [0.90, 'black'],
        800 => [0.78, 'black'], 900 => [0.70, 'black'], 950 => [0.50, 'black'],
    ];

    /**
     * The saved accent color, or null for the stock colors.
     */
    public static function color(): ?string
    {
        return BrandingSettings::current()?->accent_color;
    }

    /**
     * The brand shades from 50 to 950 as hex colors, or null when no accent color is saved.
     *
     * @return array<int, string>|null
     */
    public static function shades(): ?array
    {
        $color = self::color();

        return $color === null ? null : self::shadesOf($color);
    }

    /**
     * The brand shades worked out from one color, adjusted until text on them meets WCAG AA contrast.
     *
     * @param  string  $color  # and six hex digits
     * @return array<int, string>
     */
    public static function shadesOf(string $color): array
    {
        return once(function () use ($color): array {
            $shades = self::mixed(strtolower($color));
            if (self::readable($shades)) {
                return $shades;
            }

            // Nearest lightness first, at full chroma, then with less and less of it down to gray.
            [$lightness, $a, $b] = self::toOklab(self::toRgb($color));
            foreach ([1.0, 0.75, 0.5, 0.25, 0.0] as $vividness) {
                for ($step = 1; $step <= 200; $step++) {
                    foreach ([$lightness - $step * 0.005, $lightness + $step * 0.005] as $tried) {
                        if ($tried <= 0 || $tried >= 1) {
                            continue;
                        }
                        $shades = self::mixed(self::toHex(self::inGamut($tried, $a * $vividness, $b * $vividness)));
                        if (self::readable($shades)) {
                            return $shades;
                        }
                    }
                }
            }

            return self::mixed(self::STOCK);
        });
    }

    /**
     * Whether white button text, links on the light and dark pages, and highlight text in both themes all reach 4.5 to 1.
     *
     * @param  array<int, string>  $shades
     */
    private static function readable(array $shades): bool
    {
        $gray100 = self::toRgb('#f1f1f1');
        $gray800 = self::toRgb('#2c2729');
        $darkHighlight = array_map(fn (float $top, float $bottom): float => $top * 0.4 + $bottom * 0.6, self::toRgb($shades[900]), $gray800);

        return self::contrast([1.0, 1.0, 1.0], self::toRgb($shades[600])) >= 4.5
            && self::contrast(self::toRgb($shades[600]), $gray100) >= 4.5
            && self::contrast(self::toRgb($shades[400]), $gray800) >= 4.5
            && self::contrast(self::toRgb($shades[800]), self::toRgb($shades[50])) >= 4.5
            && self::contrast(self::toRgb($shades[100]), $darkHighlight) >= 4.5;
    }

    /**
     * The WCAG contrast ratio between two sRGB colors.
     *
     * @param  array{float, float, float}  $one
     * @param  array{float, float, float}  $other
     */
    private static function contrast(array $one, array $other): float
    {
        $luminance = function (array $rgb): float {
            [$r, $g, $b] = array_map(self::toLinear(...), $rgb);

            return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
        };
        [$x, $y] = [$luminance($one), $luminance($other)];

        return (max($x, $y) + 0.05) / (min($x, $y) + 0.05);
    }

    /**
     * The sRGB color at an OKLab lightness and direction, with its chroma cut back until it fits in sRGB.
     *
     * @return array{float, float, float}
     */
    private static function inGamut(float $lightness, float $a, float $b): array
    {
        $fits = function (array $rgb): bool {
            foreach ($rgb as $c) {
                if ($c < -0.0005 || $c > 1.0005) {
                    return false;
                }
            }

            return true;
        };

        $rgb = self::fromOklab([$lightness, $a, $b]);
        if ($fits($rgb)) {
            return $rgb;
        }

        [$low, $high] = [0.0, 1.0];
        for ($i = 0; $i < 16; $i++) {
            $mid = ($low + $high) / 2;
            $fits(self::fromOklab([$lightness, $a * $mid, $b * $mid])) ? $low = $mid : $high = $mid;
        }

        return self::fromOklab([$lightness, $a * $low, $b * $low]);
    }

    /**
     * The shades mixed from one color.
     *
     * @return array<int, string>
     */
    private static function mixed(string $color): array
    {
        $lab = self::toOklab(self::toRgb($color));
        $ends = ['white' => self::toOklab([1.0, 1.0, 1.0]), 'black' => self::toOklab([0.0, 0.0, 0.0])];

        $shades = [];
        foreach (self::MIX as $shade => [$share, $with]) {
            $mixed = array_map(fn (float $own, float $other): float => $own * $share + $other * (1 - $share), $lab, $ends[$with]);
            $shades[$shade] = $shade === 600 ? $color : self::toHex(self::fromOklab($mixed));
        }

        return $shades;
    }

    /**
     * @return array{float, float, float} sRGB channels from 0 to 1
     */
    private static function toRgb(string $hex): array
    {
        return array_map(fn (string $pair): float => hexdec($pair) / 255, str_split(substr($hex, 1), 2));
    }

    /**
     * @param  array{float, float, float}  $rgb  sRGB channels, clamped to 0 to 1
     */
    private static function toHex(array $rgb): string
    {
        return '#'.implode('', array_map(fn (float $c): string => sprintf('%02x', (int) round(max(0.0, min(1.0, $c)) * 255)), $rgb));
    }

    /**
     * @param  array{float, float, float}  $rgb
     * @return array{float, float, float} L, a and b
     */
    private static function toOklab(array $rgb): array
    {
        [$r, $g, $b] = array_map(self::toLinear(...), $rgb);

        $l = 0.4122214708 * $r + 0.5363325363 * $g + 0.0514459929 * $b;
        $m = 0.2119034982 * $r + 0.6806995451 * $g + 0.1073969566 * $b;
        $s = 0.0883024619 * $r + 0.2817188376 * $g + 0.6299787005 * $b;
        [$l, $m, $s] = array_map(fn (float $v): float => $v < 0 ? -((-$v) ** (1 / 3)) : $v ** (1 / 3), [$l, $m, $s]);

        return [
            0.2104542553 * $l + 0.7936177850 * $m - 0.0040720468 * $s,
            1.9779984951 * $l - 2.4285922050 * $m + 0.4505937099 * $s,
            0.0259040371 * $l + 0.7827717662 * $m - 0.8086757660 * $s,
        ];
    }

    /**
     * @param  array{float, float, float}  $lab
     * @return array{float, float, float} sRGB channels, which may fall outside 0 to 1
     */
    private static function fromOklab(array $lab): array
    {
        [$L, $a, $b] = $lab;
        $l = ($L + 0.3963377774 * $a + 0.2158037573 * $b) ** 3;
        $m = ($L - 0.1055613458 * $a - 0.0638541728 * $b) ** 3;
        $s = ($L - 0.0894841775 * $a - 1.2914855480 * $b) ** 3;

        return array_map(self::fromLinear(...), [
            4.0767416621 * $l - 3.3077115913 * $m + 0.2309699292 * $s,
            -1.2684380046 * $l + 2.6097574011 * $m - 0.3413193965 * $s,
            -0.0041960863 * $l - 0.7034186147 * $m + 1.7076147010 * $s,
        ]);
    }

    private static function toLinear(float $c): float
    {
        return $c <= 0.04045 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
    }

    private static function fromLinear(float $c): float
    {
        return $c <= 0.0031308 ? $c * 12.92 : 1.055 * (max(0.0, $c) ** (1 / 2.4)) - 0.055;
    }
}

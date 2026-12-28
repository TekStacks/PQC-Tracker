<?php

namespace App\Actions\Settings;

use App\Actions\Action;
use App\Actions\BrowserOnly;
use App\Models\BrandingSettings;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use App\Support\Logo;
use GdImage;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Throwable;

/**
 * Puts a logo in one slot, replacing the one there. The upload is redrawn as a PNG no larger than the slot's box, so
 * what is served is always a plain image whatever was uploaded.
 */
class UploadLogo extends Action implements BrowserOnly
{
    /** The largest file accepted, in bytes. */
    public const int MAX_BYTES = 2 * 1024 * 1024;

    /** The most pixels on either side an upload may have, since decoding takes memory in proportion to its pixels. */
    public const int MAX_SIDE = 4000;

    /** The largest a stored logo is drawn, [width, height], by shape. */
    private const array BOX = ['wide' => [800, 240], 'square' => [512, 512]];

    public function __construct(private Permission $permission) {}

    /**
     * @throws AuthorizationException without settings.update
     * @throws InvalidArgumentException for a slot that does not exist
     * @throws ValidationException under `logo` unless a PNG, JPEG or WebP image up to 2 MB and 4000 pixels a side
     */
    public function handle(Actor $actor, string $slot, UploadedFile $file): void
    {
        $this->guard($actor, fn (): bool => $this->permission->allows($actor, 'settings.update'));
        Logo::check($slot);

        $png = $this->redraw($file, str_starts_with($slot, 'square') ? 'square' : 'wide');
        $path = Logo::FOLDER.'/'.$slot.'-'.Str::random(16).'.png';
        $disk = Storage::disk('local');
        $disk->put($path, $png);

        try {
            $before = $this->transaction(function () use ($actor, $slot, $path): ?string {
                $settings = BrandingSettings::current() ?? new BrandingSettings;
                $logos = $settings->logos ?? [];
                $before = $logos[$slot] ?? null;
                $settings->fill(['logos' => [...$logos, $slot => $path]])->save();

                $verb = $before === null ? 'Added' : 'Replaced';
                $this->record($actor, $settings, 'branding_settings.updated', "{$verb} the ".Logo::SLOTS[$slot].' logo',
                    ["logos.{$slot}" => $before], ["logos.{$slot}" => $path]);

                return $before;
            });
        } catch (Throwable $e) {
            $disk->delete($path);

            throw $e;
        }

        if ($before !== null) {
            $disk->delete($before);
        }
    }

    /**
     * Reads the image from the file's content, not its name or the type the browser claims, and draws it again as a
     * PNG fitted inside the shape's box, keeping transparency.
     *
     * @throws ValidationException under `logo`
     */
    private function redraw(UploadedFile $file, string $shape): string
    {
        $wrongType = 'Upload a PNG, JPEG or WebP image.';
        $real = (string) $file->getRealPath();

        if ((int) $file->getSize() > self::MAX_BYTES) {
            throw ValidationException::withMessages(['logo' => 'The image is over 2 MB.']);
        }

        $info = @getimagesize($real);
        if ($info === false || ! in_array($info[2], [IMAGETYPE_PNG, IMAGETYPE_JPEG, IMAGETYPE_WEBP], true)) {
            throw ValidationException::withMessages(['logo' => $wrongType]);
        }
        if ($info[0] > self::MAX_SIDE || $info[1] > self::MAX_SIDE) {
            throw ValidationException::withMessages(['logo' => 'The image is over '.self::MAX_SIDE.' pixels on a side.']);
        }

        $image = @imagecreatefromstring((string) file_get_contents($real));
        if (! $image instanceof GdImage) {
            throw ValidationException::withMessages(['logo' => $wrongType]);
        }

        [$maxWidth, $maxHeight] = self::BOX[$shape];
        $width = imagesx($image);
        $height = imagesy($image);
        $scale = min(1, $maxWidth / $width, $maxHeight / $height);
        $out = imagecreatetruecolor(max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale)));
        imagealphablending($out, false);
        imagesavealpha($out, true);
        imagefill($out, 0, 0, (int) imagecolorallocatealpha($out, 0, 0, 0, 127));
        imagecopyresampled($out, $image, 0, 0, 0, 0, imagesx($out), imagesy($out), $width, $height);

        ob_start();
        imagepng($out);

        return (string) ob_get_clean();
    }
}

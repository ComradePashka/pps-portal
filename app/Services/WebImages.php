<?php

namespace App\Services;

use App\Models\MediaAsset;
use Illuminate\Support\Facades\Storage;
use Imagick;

/**
 * Makes the public copies of an original: resized, upright and without
 * metadata such as GPS coordinates.
 */
class WebImages
{
    public function create(MediaAsset $asset): void
    {
        $public = Storage::disk(config('portal.media.public_disk'));
        $missing = array_filter(
            config('portal.media.widths'),
            fn (int $width): bool => ! $public->exists($asset->webPath($width)),
        );

        $missingShares = array_filter(['preview', 'social'], fn (string $kind): bool => ! $public->exists($asset->sharePath($kind)));

        if ($missing === [] && $missingShares === []) {
            return;
        }

        $image = new Imagick;
        $image->readImageBlob((string) Storage::disk($asset->disk)->get($asset->path));
        $image->setFirstIterator();
        $image->autoOrient();
        $image->transformImageColorspace(Imagick::COLORSPACE_SRGB);
        $image->stripImage();

        foreach ($missing as $width) {
            $copy = $image->getImage();

            if ($copy->getImageWidth() > $width) {
                $copy->resizeImage($width, 0, Imagick::FILTER_LANCZOS, 1);
            }

            $copy->setImageFormat('webp');
            $copy->setImageCompressionQuality(82);
            $public->put($asset->webPath($width), $copy->getImageBlob());
            $copy->clear();
        }

        foreach ($missingShares as $kind) {
            $copy = $kind === 'preview' ? $this->framed($image, 1200, 630) : $this->forInstagram($image);
            $copy->setImageFormat('jpeg');
            $copy->setImageCompressionQuality(85);
            $public->put($asset->sharePath($kind), $copy->getImageBlob());
            $copy->clear();
        }

        $image->clear();
    }

    /**
     * Instagram accepts JPEG only, between 4:5 and 1.91:1 and up to 1440 px wide.
     */
    private function forInstagram(Imagick $image): Imagick
    {
        $ratio = $image->getImageWidth() / $image->getImageHeight();

        if ($ratio < 0.8) {
            return $this->framed($image, 1080, 1350);
        }

        if ($ratio > 1.9) {
            return $this->framed($image, 1440, 760);
        }

        $copy = $this->flattened($image);
        $copy->resizeImage(max(320, min(1440, $copy->getImageWidth())), 0, Imagick::FILTER_LANCZOS, 1);

        return $copy;
    }

    /**
     * Fill the frame. A picture of a different shape is shown whole on a blurred
     * background, so faces are not cut off.
     */
    private function framed(Imagick $image, int $width, int $height): Imagick
    {
        $source = $this->flattened($image);
        $shape = ($source->getImageWidth() / $source->getImageHeight()) / ($width / $height);

        if ($shape > 0.8 && $shape < 1.25) {
            $source->cropThumbnailImage($width, $height);

            return $source;
        }

        $background = clone $source;
        // Blurring a tiny copy looks the same and is much faster.
        $background->cropThumbnailImage(intdiv($width, 20), intdiv($height, 20));
        $background->blurImage(0, 2);
        $background->resizeImage($width, $height, Imagick::FILTER_TRIANGLE, 1);
        $background->modulateImage(60, 100, 100);

        $source->resizeImage($width, $height, Imagick::FILTER_LANCZOS, 1, true);
        $background->compositeImage(
            $source,
            Imagick::COMPOSITE_OVER,
            intdiv($width - $source->getImageWidth(), 2),
            intdiv($height - $source->getImageHeight(), 2),
        );
        $source->clear();

        return $background;
    }

    private function flattened(Imagick $image): Imagick
    {
        $copy = $image->getImage();
        $copy->setImageBackgroundColor('white');
        $copy->setImageAlphaChannel(Imagick::ALPHACHANNEL_REMOVE);

        return $copy;
    }

    public function delete(MediaAsset $asset): void
    {
        Storage::disk(config('portal.media.public_disk'))->deleteDirectory("media/{$asset->id}");
    }
}

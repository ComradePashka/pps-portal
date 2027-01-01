<?php

namespace App\Services;

use App\Models\Brand;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Imagick;

/**
 * A Brand's logo and favicon. The file name has a hash, so browsers notice changes.
 */
class BrandImages
{
    /**
     * A payment QR code. PNG keeps its edges sharp, so phones can read it.
     */
    public function storeQr(Brand $brand, UploadedFile $file): string
    {
        $image = new Imagick;
        $image->readImageBlob($file->getContent());
        $image->setFirstIterator();
        $image->autoOrient();
        $image->stripImage();

        if ($image->getImageWidth() > 1000 || $image->getImageHeight() > 1400) {
            $image->thumbnailImage(1000, 1400, true);
        }

        $image->setImageFormat('png');
        $path = "brands/{$brand->id}/qr-".Str::random(20).'.png';
        Storage::disk(config('portal.media.public_disk'))->put($path, $image->getImageBlob());

        return $path;
    }

    /**
     * @param  'logo'|'favicon'  $kind
     */
    public function replace(Brand $brand, string $kind, ?UploadedFile $file): void
    {
        $disk = Storage::disk(config('portal.media.public_disk'));
        $old = $brand->{"{$kind}_path"};
        $path = null;

        if ($file !== null) {
            $image = new Imagick;
            $image->setBackgroundColor('transparent');
            $image->readImageBlob($file->getContent());
            $image->setFirstIterator();
            $image->stripImage();

            if ($kind === 'favicon') {
                $side = 180;
                $image->thumbnailImage($side, $side, true, true);
            } elseif ($image->getImageWidth() > 800 || $image->getImageHeight() > 400) {
                $image->thumbnailImage(800, 400, true);
            }

            $image->setImageFormat($kind === 'favicon' ? 'png' : 'webp');
            $contents = $image->getImageBlob();
            $path = "brands/{$brand->id}/{$kind}-".substr(sha1($contents), 0, 12).($kind === 'favicon' ? '.png' : '.webp');
            $disk->put($path, $contents);
        }

        $brand->update(["{$kind}_path" => $path]);

        if ($old !== null && $old !== $path) {
            $disk->delete($old);
        }
    }
}

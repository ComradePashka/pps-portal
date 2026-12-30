<?php

namespace App\Console\Commands;

use App\Models\MediaAsset;
use App\Services\WebImages;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

#[Signature('media:refresh-copies')]
#[Description('Make missing public copies of images in use, for example after a new size was added')]
class RefreshMediaCopiesCommand extends Command
{
    public function handle(WebImages $images): int
    {
        $assets = MediaAsset::query()->whereHas('uses', fn (Builder $uses) => $uses->whereNull('removed_at'));
        $this->withProgressBar($assets->lazyById(50), fn (MediaAsset $asset) => $images->create($asset));
        $this->newLine();

        return self::SUCCESS;
    }
}

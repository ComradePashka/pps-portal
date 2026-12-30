<?php

namespace App\Services\Distribution;

use App\Models\BrandMedia;
use App\Models\Gallery;
use App\Models\Page;
use App\Models\Product;
use App\Models\Service;

/**
 * Which channels are preselected for a piece of content: its own choice, then
 * its collection, then its section, then the Brand's default.
 */
class ChannelRules
{
    /** @return list<int> */
    public static function for(BrandMedia|Gallery|Page|Product|Service $item): array
    {
        $brand = $item->brand;
        $section = (string) array_search($item::class, ShareContent::TYPES, true);
        $chosen = match (true) {
            $item instanceof Gallery => $item->channel_ids,
            $item instanceof Page => $item->channel_ids ?? $item->parent?->channel_ids,
            default => null,
        } ?? $brand->section_channels[$section] ?? null;

        return array_values($brand->channels
            ->filter(fn ($channel): bool => $chosen === null ? $channel->is_default : in_array($channel->id, $chosen, true))
            ->pluck('id')->all());
    }
}

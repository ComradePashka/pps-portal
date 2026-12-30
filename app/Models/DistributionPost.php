<?php

namespace App\Models;

use App\Enums\PostStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * One piece of content sent, or to be sent, to one channel.
 */
#[Fillable(['channel_id', 'created_by_user_id', 'shareable_type', 'shareable_id', 'channel_name', 'title', 'text', 'status', 'attempts', 'error', 'external_id', 'external_url', 'published_at'])]
class DistributionPost extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['status' => PostStatus::class, 'published_at' => 'datetime'];
    }

    /** @return BelongsTo<Brand, $this> */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /** @return BelongsTo<DistributionChannel, $this> */
    public function channel(): BelongsTo
    {
        return $this->belongsTo(DistributionChannel::class);
    }

    /** @return MorphTo<Model, $this> */
    public function shareable(): MorphTo
    {
        return $this->morphTo();
    }

    /** A worker that was stopped half-way leaves a post in Publishing. */
    public function canRetry(): bool
    {
        return $this->channel_id !== null && $this->shareable_id !== null && ($this->status === PostStatus::Failed
            || ($this->status === PostStatus::Publishing && $this->updated_at->lt(now()->subMinutes(15))));
    }
}

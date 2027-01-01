<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use App\Models\Concerns\HasBrandSlug;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

/**
 * Something a Brand needs money for. It leaves the public list when the owner
 * marks it as done.
 */
#[Fillable(['cover_id', 'title', 'slug', 'summary', 'body', 'target_cents', 'position', 'is_published', 'completed_at'])]
class FundingGoal extends Model
{
    use HasBrandSlug;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['target_cents' => 'integer', 'is_published' => 'boolean', 'completed_at' => 'datetime'];
    }

    /** @param Builder<FundingGoal> $query */
    public function scopeOpen(Builder $query): void
    {
        $query->where('is_published', true)->whereNull('completed_at');
    }

    /** @param Builder<FundingGoal> $query */
    public function scopeWithCollected(Builder $query): void
    {
        $query->withSum(['payments as collected_cents' => fn (Builder $payments) => $payments->where('payments.status', PaymentStatus::Paid)], 'amount_cents');
    }

    /** @return BelongsTo<BrandMedia, $this> */
    public function cover(): BelongsTo
    {
        return $this->belongsTo(BrandMedia::class, 'cover_id')->whereNull('removed_at');
    }

    /** @return HasMany<Donation, $this> */
    public function donations(): HasMany
    {
        return $this->hasMany(Donation::class);
    }

    /** @return HasManyThrough<Payment, Donation, $this> */
    public function payments(): HasManyThrough
    {
        return $this->hasManyThrough(Payment::class, Donation::class);
    }

    /** Needs withCollected(). */
    public function isCollected(): bool
    {
        return (int) $this->collected_cents >= $this->target_cents;
    }

    public function path(): string
    {
        return "/support/{$this->slug}";
    }

    /** @return array<string, mixed> */
    public function toPublicArray(): array
    {
        return [
            ...$this->only(['title', 'summary', 'target_cents']),
            'collected_cents' => (int) $this->collected_cents,
            'path' => $this->path(),
            'cover' => $this->cover?->asset->webUrl(config('portal.media.widths.thumbnail')),
        ];
    }
}

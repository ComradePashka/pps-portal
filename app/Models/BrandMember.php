<?php

namespace App\Models;

use App\Enums\BrandRole;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Rows are kept when a collaborator leaves, so the agreement stays on record.
 */
#[Fillable(['user_id', 'role', 'agreement_version', 'agreement_accepted_at', 'left_at'])]
class BrandMember extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'role' => BrandRole::class,
            'agreement_accepted_at' => 'datetime',
            'left_at' => 'datetime',
        ];
    }

    /** @param Builder<BrandMember> $query */
    public function scopeActive(Builder $query): void
    {
        $query->whereNull('left_at')->whereNotNull('agreement_accepted_at');
    }

    /** @return BelongsTo<Brand, $this> */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

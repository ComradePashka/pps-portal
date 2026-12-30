<?php

namespace App\Models;

use App\Enums\BrandRole;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['invited_by_user_id', 'email', 'role', 'token_hash', 'expires_at', 'accepted_at'])]
class BrandInvitation extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'role' => BrandRole::class,
            'expires_at' => 'datetime',
            'accepted_at' => 'datetime',
        ];
    }

    /** @param Builder<BrandInvitation> $query */
    public function scopePending(Builder $query): void
    {
        $query->whereNull('accepted_at')->where('expires_at', '>', now());
    }

    public static function findPending(string $token): ?self
    {
        return self::query()->pending()->with('brand')->where('token_hash', hash('sha256', $token))->first();
    }

    /** @return BelongsTo<Brand, $this> */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }
}

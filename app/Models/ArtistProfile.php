<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * The public face of a person. It belongs to the person, not to a Brand.
 */
#[Fillable(['name', 'bio', 'links'])]
class ArtistProfile extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['links' => 'array'];
    }

    protected static function booted(): void
    {
        static::creating(function (ArtistProfile $profile): void {
            $base = Str::slug($profile->name) ?: 'artist';
            $profile->slug ??= self::query()->where('slug', $base)->exists() ? $base.'-'.Str::lower(Str::random(6)) : $base;
        });
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<MediaCredit, $this> */
    public function credits(): HasMany
    {
        return $this->hasMany(MediaCredit::class);
    }
}

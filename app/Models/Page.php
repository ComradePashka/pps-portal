<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * An owner-written page. A page with children is a collection and lists them.
 */
#[Fillable(['parent_id', 'editor_user_id', 'cover_id', 'form_id', 'title', 'slug', 'summary', 'body', 'seo_title', 'seo_description', 'is_published', 'in_menu', 'position', 'channel_ids'])]
class Page extends Model
{
    /** Top-level addresses that the application itself uses. */
    public const RESERVED = ['gallery', 'photos', 'artists', 'services', 'shop', 'cart', 'checkout', 'orders', 'support', 'supporters', 'donations', 'forms', 'auth', 'storage', 'build', 'up', 'login', 'logout', 'register', 'oauth', 'api'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_published' => 'boolean', 'in_menu' => 'boolean', 'channel_ids' => 'array'];
    }

    /** @param Builder<Page> $query */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true);
    }

    /** @return BelongsTo<Brand, $this> */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /** @return BelongsTo<Page, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class);
    }

    /** @return BelongsTo<User, $this> */
    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'editor_user_id');
    }

    /** @return HasMany<Page, $this> */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('position')->orderBy('title');
    }

    /** @return BelongsTo<BrandMedia, $this> */
    public function cover(): BelongsTo
    {
        return $this->belongsTo(BrandMedia::class, 'cover_id')->whereNull('removed_at');
    }

    /** @return BelongsTo<Form, $this> */
    public function form(): BelongsTo
    {
        return $this->belongsTo(Form::class);
    }

    public function path(): string
    {
        return $this->parent === null ? "/{$this->slug}" : "/{$this->parent->slug}/{$this->slug}";
    }

    public function isVisible(): bool
    {
        return $this->is_published && ($this->parent === null || $this->parent->is_published);
    }
}

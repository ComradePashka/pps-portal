<?php

namespace App\Models;

use App\Models\Concerns\HasBrandSlug;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Something a Brand does for customers, optionally with a request form.
 */
#[Fillable(['form_id', 'cover_id', 'name', 'slug', 'description', 'body', 'price_note', 'contacts', 'is_published', 'position'])]
class Service extends Model
{
    use HasBrandSlug;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_published' => 'boolean'];
    }

    /** @param Builder<Service> $query */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true)->whereNotNull('slug');
    }

    /** @return BelongsTo<Form, $this> */
    public function form(): BelongsTo
    {
        return $this->belongsTo(Form::class);
    }

    /** @return BelongsTo<BrandMedia, $this> */
    public function cover(): BelongsTo
    {
        return $this->belongsTo(BrandMedia::class, 'cover_id')->whereNull('removed_at');
    }

    public function path(): string
    {
        return "/services/{$this->slug}";
    }
}

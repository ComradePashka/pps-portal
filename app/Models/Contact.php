<?php

namespace App\Models;

use App\Enums\ContactStage;
use App\Models\Concerns\SearchesText;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * A potential or actual customer of one Brand. Brands never share contacts.
 */
#[Fillable(['name', 'email', 'phone', 'phone_key', 'stage', 'notes'])]
class Contact extends Model
{
    use SearchesText;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['stage' => ContactStage::class];
    }

    /** @return list<string> */
    protected function searchable(): array
    {
        return ['name', 'email', 'phone', 'notes'];
    }

    /** @return BelongsTo<Brand, $this> */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /** @return HasMany<Inquiry, $this> */
    public function inquiries(): HasMany
    {
        return $this->hasMany(Inquiry::class)->latest();
    }

    /** @return HasMany<Order, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class)->latest();
    }

    /**
     * The contact with this email or phone, or a new one. Nobody has proved they
     * own the address, so an existing contact is never changed here.
     */
    public static function match(Brand $brand, string $name, ?string $email, ?string $phone): self
    {
        $email = $email === null ? null : Str::lower($email);
        $phoneKey = self::phoneKey($phone);

        $existing = $email !== null
            ? $brand->contacts()->firstWhere('email', $email)
            : $brand->contacts()->firstWhere('phone_key', $phoneKey);

        $details = ['name' => $name, 'phone' => $phone, 'phone_key' => $phoneKey, 'stage' => ContactStage::Lead];

        return $existing ?? ($email !== null
            ? $brand->contacts()->createOrFirst(['email' => $email], $details)
            : $brand->contacts()->create($details));
    }

    public static function phoneKey(?string $phone): ?string
    {
        return preg_replace('/[^a-z0-9@]/', '', Str::lower((string) $phone)) ?: null;
    }
}

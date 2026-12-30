<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * The token is the customer's private link, so guests can follow their order.
 */
#[Fillable(['token', 'contact_id', 'payment_method_id', 'status', 'name', 'email', 'phone', 'shipping_name', 'address', 'note', 'currency', 'shipping_cents', 'total_cents', 'tracking', 'expires_at'])]
class Order extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['status' => OrderStatus::class, 'expires_at' => 'datetime'];
    }

    /** @return BelongsTo<Brand, $this> */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /** @return BelongsTo<PaymentMethod, $this> */
    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class);
    }

    /** @return HasMany<OrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /** @return HasMany<OrderEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(OrderEvent::class)->orderBy('id');
    }

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** @return HasOne<Payment, $this> */
    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }

    public function url(): string
    {
        return (string) $this->brand->primaryDomain()?->url("/orders/{$this->token}");
    }

    public function isPaidFor(): bool
    {
        return $this->payment?->status === PaymentStatus::Paid;
    }
}

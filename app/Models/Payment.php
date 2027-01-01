<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[Fillable(['payment_method_id', 'provider', 'status', 'amount_cents', 'currency', 'reference', 'capture_reference', 'paid_at'])]
class Payment extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['status' => PaymentStatus::class, 'paid_at' => 'datetime'];
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<Donation, $this> */
    public function donation(): BelongsTo
    {
        return $this->belongsTo(Donation::class);
    }

    /** What the customer sees at the payment provider. */
    public function description(): string
    {
        return $this->order !== null
            ? "{$this->order->brand->name}, order {$this->order_id}"
            : Str::limit("{$this->donation->brand->name}, support: {$this->donation->goal->title}", 120);
    }

    /** @return BelongsTo<PaymentMethod, $this> */
    public function method(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class, 'payment_method_id');
    }
}

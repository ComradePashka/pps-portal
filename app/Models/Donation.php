<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * One contribution to a goal. Its amount and state are those of its payment. The
 * token is the supporter's private link.
 */
#[Fillable(['token', 'funding_goal_id', 'contact_id', 'payment_method_id', 'name', 'email', 'message', 'is_public', 'is_hidden'])]
class Donation extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_public' => 'boolean', 'is_hidden' => 'boolean'];
    }

    /**
     * Received, and both the supporter and the owner agree to show it.
     *
     * @param  Builder<Donation>  $query
     */
    public function scopeListed(Builder $query): void
    {
        $query->where('is_public', true)->where('is_hidden', false)->whereRelation('payment', 'status', PaymentStatus::Paid);
    }

    /** @return BelongsTo<Brand, $this> */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /** @return BelongsTo<FundingGoal, $this> */
    public function goal(): BelongsTo
    {
        return $this->belongsTo(FundingGoal::class, 'funding_goal_id');
    }

    /** @return BelongsTo<Contact, $this> */
    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    /** @return BelongsTo<PaymentMethod, $this> */
    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class);
    }

    /** @return HasOne<Payment, $this> */
    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    public function url(): string
    {
        return (string) $this->brand->primaryDomain()?->url("/donations/{$this->token}");
    }
}

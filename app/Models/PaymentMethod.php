<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * A way to pay one Brand: written instructions or a payment provider account.
 */
#[Fillable(['provider', 'label', 'instructions', 'network', 'account', 'qr_path', 'credentials', 'is_active'])]
#[Hidden(['credentials'])]
class PaymentMethod extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['credentials' => 'encrypted:array', 'is_active' => 'boolean'];
    }

    /**
     * How to pay, for the person who has to.
     *
     * @return array{label: string, instructions: string|null, network: string|null, account: string|null, qr: string|null, online: bool}
     */
    public function toPublicArray(): array
    {
        return [
            ...$this->only(['label', 'instructions', 'network', 'account']),
            'qr' => $this->qr_path === null ? null : Storage::disk(config('portal.media.public_disk'))->url($this->qr_path),
            'online' => $this->provider !== 'manual',
        ];
    }

    /** @return BelongsTo<Brand, $this> */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }
}

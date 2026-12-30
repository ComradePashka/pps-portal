<?php

namespace App\Models;

use App\Enums\InquiryStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One submitted form.
 *
 * @property array{name: string, email: string|null, phone: string|null} $sender
 * @property list<array{label: string, type: string, value: mixed}> $answers
 */
#[Fillable(['contact_id', 'form_id', 'service_id', 'subject', 'sender', 'answers', 'status', 'notes'])]
class Inquiry extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['sender' => 'array', 'answers' => 'array', 'status' => InquiryStatus::class];
    }

    /** @return BelongsTo<Brand, $this> */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /** @return BelongsTo<Contact, $this> */
    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }
}

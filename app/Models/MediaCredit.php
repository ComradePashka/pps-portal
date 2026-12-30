<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Authorship. The name is stored too, so credit survives a deleted profile.
 */
#[Fillable(['artist_profile_id', 'name', 'role'])]
class MediaCredit extends Model
{
    /** @return BelongsTo<ArtistProfile, $this> */
    public function artistProfile(): BelongsTo
    {
        return $this->belongsTo(ArtistProfile::class);
    }
}

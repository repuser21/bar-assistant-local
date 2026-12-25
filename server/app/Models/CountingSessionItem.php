<?php

declare(strict_types=1);

namespace Kami\Cocktail\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CountingSessionItem extends BaseModel
{
    public $timestamps = false;

    /**
     * @return BelongsTo<CountingSession, $this>
     */
    public function countingSession(): BelongsTo
    {
        return $this->belongsTo(CountingSession::class);
    }
}

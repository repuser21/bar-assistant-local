<?php

declare(strict_types=1);

namespace Kami\Cocktail\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class CountingSession extends BaseModel
{
    public $timestamps = false;

    protected $casts = [
        'started_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    /**
     * @return HasMany<CountingSessionItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(CountingSessionItem::class);
    }
}

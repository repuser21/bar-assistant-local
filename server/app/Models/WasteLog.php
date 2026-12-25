<?php

declare(strict_types=1);

namespace Kami\Cocktail\Models;

class WasteLog extends BaseModel
{
    public $timestamps = false;

    protected $casts = [
        'created_at' => 'datetime',
    ];
}

<?php

declare(strict_types=1);

namespace BarAssistant\Domain\Bar;

enum WasteLogCategory: string
{
    case Spillage = 'spillage';
    case Breakage = 'breakage';
    case Spoilage = 'spoilage';
    case Overpouring = 'overpouring';
    case Other = 'other';
}

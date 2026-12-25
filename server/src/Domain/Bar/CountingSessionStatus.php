<?php

declare(strict_types=1);

namespace BarAssistant\Domain\Bar;

enum CountingSessionStatus: string
{
    case Open = 'open';
    case Closed = 'closed';
}

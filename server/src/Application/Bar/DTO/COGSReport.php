<?php

declare(strict_types=1);

namespace BarAssistant\Application\Bar\DTO;

use DateTimeImmutable;
use BarAssistant\Domain\Common\Price;
use BarAssistant\Domain\Bar\CountingSessionId;

final readonly class COGSReport
{
    /**
     * @param COGSReportItem[] $items
     */
    public function __construct(
        public CountingSessionId $sessionId,
        public Price $totalCOGS,
        public array $items,
        public DateTimeImmutable $generatedAt,
    ) {
    }
}

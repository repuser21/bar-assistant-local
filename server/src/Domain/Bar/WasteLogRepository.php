<?php

declare(strict_types=1);

namespace BarAssistant\Domain\Bar;

use DateTimeImmutable;

interface WasteLogRepository
{
    public function save(WasteLog $wasteLog): WasteLog;

    /**
     * @return WasteLog[]
     */
    public function findByBarId(BarId $barId): array;

    /**
     * @return WasteLog[]
     */
    public function findByBarIdAndDateRange(BarId $barId, DateTimeImmutable $from, DateTimeImmutable $to): array;
}

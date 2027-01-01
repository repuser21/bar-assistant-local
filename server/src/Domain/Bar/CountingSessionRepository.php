<?php

declare(strict_types=1);

namespace BarAssistant\Domain\Bar;

interface CountingSessionRepository
{
    /**
     * Save a counting session with its items (insert or update)
     */
    public function save(CountingSession $session): CountingSession;

    public function findById(CountingSessionId $id): ?CountingSession;

    public function findOpenByBarId(BarId $barId): ?CountingSession;

    /**
     * @return CountingSession[]
     */
    public function findByBarId(BarId $barId): array;

    public function delete(CountingSessionId $id): void;
}

<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Controllers\Concerns;

use Closure;
use Illuminate\Http\JsonResponse;
use BarAssistant\Domain\Exception\DomainException;
use BarAssistant\Application\Exception\EntityNotFoundException;

trait TranslatesInventoryErrors
{
    /**
     * Runs the action and turns business errors into HTTP responses: 404 for a missing entity, 422 for a broken business rule.
     *
     * @param Closure(): JsonResponse $action
     */
    private function respond(Closure $action): JsonResponse
    {
        try {
            return $action();
        } catch (EntityNotFoundException $e) {
            return response()->json(['message' => $e->getMessage()], 404);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}

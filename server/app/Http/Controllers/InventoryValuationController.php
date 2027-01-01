<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Controllers;

use Illuminate\Http\Request;
use Kami\Cocktail\Models\Bar;
use OpenApi\Attributes as OAT;
use Illuminate\Http\JsonResponse;
use Kami\Cocktail\OpenAPI as BAO;
use BarAssistant\Domain\Bar\BarId;
use BarAssistant\Domain\Bar\CountingSessionId;
use Kami\Cocktail\Http\Presenters\InventoryPresenter;
use BarAssistant\Application\Bar\CountingSessionService;
use BarAssistant\Application\Bar\InventoryValuationService;
use Kami\Cocktail\Http\Controllers\Concerns\TranslatesInventoryErrors;

class InventoryValuationController extends Controller
{
    use TranslatesInventoryErrors;

    #[OAT\Get(path: '/bars/{id}/inventory/valuation', tags: ['Bar inventory'], operationId: 'inventoryValuation', summary: 'Inventory sitting value', description: 'Value of the stock currently on the shelf; unpriced ingredients are flagged and excluded from totals', parameters: [
        new BAO\Parameters\DatabaseIdParameter(),
    ])]
    #[OAT\Response(response: 200, description: 'Successful response')]
    #[BAO\NotAuthorizedResponse]
    #[BAO\NotFoundResponse]
    public function valuation(Request $request, InventoryValuationService $service, int $id): JsonResponse
    {
        $bar = Bar::findOrFail($id);
        if ($request->user()->cannot('show', $bar)) {
            abort(403);
        }

        return $this->respond(fn (): JsonResponse => response()->json([
            'data' => InventoryPresenter::sittingValue($service->calculateSittingValue(new BarId($bar->id), $bar->settings['default_currency'] ?? null)),
        ]));
    }

    #[OAT\Get(path: '/bars/{id}/inventory/cogs/{sessionId}', tags: ['Bar inventory'], operationId: 'inventoryCogs', summary: 'Cost of goods sold', description: 'COGS of a closed counting session', parameters: [
        new BAO\Parameters\DatabaseIdParameter(),
        new OAT\Parameter(name: 'sessionId', in: 'path', required: true, schema: new OAT\Schema(type: 'integer')),
    ])]
    #[OAT\Response(response: 200, description: 'Successful response')]
    #[BAO\NotAuthorizedResponse]
    #[BAO\NotFoundResponse]
    public function cogs(Request $request, InventoryValuationService $service, CountingSessionService $sessions, int $id, int $sessionId): JsonResponse
    {
        $bar = Bar::findOrFail($id);
        if ($request->user()->cannot('show', $bar)) {
            abort(403);
        }

        return $this->respond(function () use ($service, $sessions, $bar, $sessionId): JsonResponse {
            // Makes sure the session belongs to this bar before reporting on it
            $sessions->getSession(new BarId($bar->id), new CountingSessionId($sessionId));

            return response()->json([
                'data' => InventoryPresenter::cogs($service->calculateCOGS(new CountingSessionId($sessionId), $bar->settings['default_currency'] ?? null)),
            ]);
        });
    }

    #[OAT\Get(path: '/bars/{id}/inventory/pour-cost-analytics', tags: ['Bar inventory'], operationId: 'pourCostAnalytics', summary: 'Pour cost analytics', parameters: [
        new BAO\Parameters\DatabaseIdParameter(),
    ])]
    #[OAT\Response(response: 200, description: 'Successful response')]
    #[BAO\NotAuthorizedResponse]
    #[BAO\NotFoundResponse]
    public function pourCostAnalytics(Request $request, InventoryValuationService $service, int $id): JsonResponse
    {
        $bar = Bar::findOrFail($id);
        if ($request->user()->cannot('show', $bar)) {
            abort(403);
        }

        return $this->respond(fn (): JsonResponse => response()->json([
            'data' => InventoryPresenter::pourCostAnalytics($service->getPourCostAnalytics(new BarId($bar->id), $bar->settings['default_currency'] ?? null)),
        ]));
    }
}

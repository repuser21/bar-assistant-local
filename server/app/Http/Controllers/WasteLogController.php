<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Controllers;

use DateTimeImmutable;
use Illuminate\Http\Request;
use Kami\Cocktail\Models\Bar;
use OpenApi\Attributes as OAT;
use Illuminate\Http\JsonResponse;
use Kami\Cocktail\OpenAPI as BAO;
use BarAssistant\Domain\Bar\BarId;
use Kami\Cocktail\Models\Ingredient;
use Kami\Cocktail\Http\Requests\LogWasteRequest;
use BarAssistant\Application\Bar\WasteLogService;
use Kami\Cocktail\Http\Presenters\InventoryPresenter;
use Kami\Cocktail\Http\Controllers\Concerns\TranslatesInventoryErrors;
use BarAssistant\Application\Bar\DTO\LogWasteRequest as LogWasteCommand;

class WasteLogController extends Controller
{
    use TranslatesInventoryErrors;

    #[OAT\Post(path: '/bars/{id}/waste-logs', tags: ['Bar inventory'], operationId: 'logWaste', summary: 'Log waste', description: 'Records a waste event and deducts it from stock, never below zero', parameters: [
        new BAO\Parameters\DatabaseIdParameter(),
    ])]
    #[OAT\Response(response: 201, description: 'Successful response')]
    #[BAO\NotAuthorizedResponse]
    #[BAO\NotFoundResponse]
    public function store(LogWasteRequest $request, WasteLogService $service, int $id): JsonResponse
    {
        $bar = Bar::findOrFail($id);
        if ($request->user()->cannot('manageShelf', $bar)) {
            abort(403);
        }

        $ingredientId = (int) $request->input('ingredient_id');
        if (!Ingredient::where('bar_id', $bar->id)->where('id', $ingredientId)->exists()) {
            return response()->json(['message' => 'The ingredient was not found'], 404);
        }

        return $this->respond(fn (): JsonResponse => response()->json([
            'data' => InventoryPresenter::wasteLog($service->logWaste(new LogWasteCommand(
                barId: $bar->id,
                ingredientId: $ingredientId,
                quantity: (float) $request->input('quantity'),
                units: (string) $request->input('units'),
                bottleCount: $request->input('bottle_count') === null ? null : (int) $request->input('bottle_count'),
                reason: (string) $request->input('reason'),
                category: (string) $request->input('category'),
                notes: $request->input('notes'),
            ))),
        ], 201));
    }

    #[OAT\Get(path: '/bars/{id}/waste-logs', tags: ['Bar inventory'], operationId: 'listWasteLogs', summary: 'List waste logs', parameters: [
        new BAO\Parameters\DatabaseIdParameter(),
        new OAT\Parameter(name: 'from', in: 'query', required: false, schema: new OAT\Schema(type: 'string', format: 'date-time')),
        new OAT\Parameter(name: 'to', in: 'query', required: false, schema: new OAT\Schema(type: 'string', format: 'date-time')),
    ])]
    #[OAT\Response(response: 200, description: 'Successful response')]
    #[BAO\NotAuthorizedResponse]
    #[BAO\NotFoundResponse]
    public function index(Request $request, WasteLogService $service, int $id): JsonResponse
    {
        $bar = Bar::findOrFail($id);
        if ($request->user()->cannot('show', $bar)) {
            abort(403);
        }

        $request->validate([
            'from' => 'nullable|date',
            'to' => 'nullable|date',
        ]);

        $from = $request->input('from');
        $to = $request->input('to');

        return $this->respond(fn (): JsonResponse => response()->json([
            'data' => array_map(InventoryPresenter::wasteLog(...), $service->listWasteLogs(
                new BarId($bar->id),
                $from === null ? null : new DateTimeImmutable((string) $from),
                $to === null ? null : new DateTimeImmutable((string) $to),
            )),
        ]));
    }
}

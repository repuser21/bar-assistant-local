<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Controllers;

use Illuminate\Http\Request;
use Kami\Cocktail\Models\Bar;
use OpenApi\Attributes as OAT;
use Illuminate\Http\JsonResponse;
use Kami\Cocktail\OpenAPI as BAO;
use BarAssistant\Domain\Bar\BarId;
use Kami\Cocktail\Models\Ingredient;
use BarAssistant\Domain\Bar\CountingSessionId;
use Kami\Cocktail\Http\Requests\RecordCountRequest;
use Kami\Cocktail\Http\Presenters\InventoryPresenter;
use BarAssistant\Application\Bar\CountingSessionService;
use Kami\Cocktail\Http\Requests\StartCountingSessionRequest;
use Kami\Cocktail\Http\Controllers\Concerns\TranslatesInventoryErrors;
use BarAssistant\Application\Bar\DTO\RecordCountRequest as RecordCountCommand;

class CountingSessionController extends Controller
{
    use TranslatesInventoryErrors;

    #[OAT\Post(path: '/bars/{id}/counting-sessions', tags: ['Bar inventory'], operationId: 'startCountingSession', summary: 'Start counting session', description: 'Snapshots the current stock as the opening levels of a new counting session', parameters: [
        new BAO\Parameters\DatabaseIdParameter(),
    ])]
    #[OAT\Response(response: 201, description: 'Successful response')]
    #[BAO\NotAuthorizedResponse]
    #[BAO\NotFoundResponse]
    public function store(StartCountingSessionRequest $request, CountingSessionService $service, int $id): JsonResponse
    {
        $bar = Bar::findOrFail($id);
        if ($request->user()->cannot('manageShelf', $bar)) {
            abort(403);
        }

        return $this->respond(fn (): JsonResponse => response()->json([
            'data' => InventoryPresenter::session($service->startSession(new BarId($bar->id), (string) $request->input('name'))),
        ], 201));
    }

    #[OAT\Get(path: '/bars/{id}/counting-sessions', tags: ['Bar inventory'], operationId: 'listCountingSessions', summary: 'List counting sessions', parameters: [
        new BAO\Parameters\DatabaseIdParameter(),
    ])]
    #[OAT\Response(response: 200, description: 'Successful response')]
    #[BAO\NotAuthorizedResponse]
    #[BAO\NotFoundResponse]
    public function index(Request $request, CountingSessionService $service, int $id): JsonResponse
    {
        $bar = Bar::findOrFail($id);
        if ($request->user()->cannot('show', $bar)) {
            abort(403);
        }

        return $this->respond(fn (): JsonResponse => response()->json([
            'data' => array_map(InventoryPresenter::session(...), $service->listSessions(new BarId($bar->id))),
        ]));
    }

    #[OAT\Get(path: '/bars/{id}/counting-sessions/{sessionId}', tags: ['Bar inventory'], operationId: 'showCountingSession', summary: 'Show counting session', parameters: [
        new BAO\Parameters\DatabaseIdParameter(),
        new OAT\Parameter(name: 'sessionId', in: 'path', required: true, schema: new OAT\Schema(type: 'integer')),
    ])]
    #[OAT\Response(response: 200, description: 'Successful response')]
    #[BAO\NotAuthorizedResponse]
    #[BAO\NotFoundResponse]
    public function show(Request $request, CountingSessionService $service, int $id, int $sessionId): JsonResponse
    {
        $bar = Bar::findOrFail($id);
        if ($request->user()->cannot('show', $bar)) {
            abort(403);
        }

        return $this->respond(fn (): JsonResponse => response()->json([
            'data' => InventoryPresenter::session($service->getSession(new BarId($bar->id), new CountingSessionId($sessionId))),
        ]));
    }

    #[OAT\Put(path: '/bars/{id}/counting-sessions/{sessionId}/items/{ingredientId}', tags: ['Bar inventory'], operationId: 'recordCount', summary: 'Record closing count', parameters: [
        new BAO\Parameters\DatabaseIdParameter(),
        new OAT\Parameter(name: 'sessionId', in: 'path', required: true, schema: new OAT\Schema(type: 'integer')),
        new OAT\Parameter(name: 'ingredientId', in: 'path', required: true, schema: new OAT\Schema(type: 'integer')),
    ], requestBody: new OAT\RequestBody(
        required: true,
        content: [
            new OAT\JsonContent(type: 'object', properties: [
                new OAT\Property(property: 'quantity', type: 'number'),
                new OAT\Property(property: 'units', type: 'string'),
                new OAT\Property(property: 'bottle_count', type: 'integer', nullable: true),
            ]),
        ]
    ))]
    #[OAT\Response(response: 200, description: 'Successful response')]
    #[BAO\NotAuthorizedResponse]
    #[BAO\NotFoundResponse]
    public function recordCount(RecordCountRequest $request, CountingSessionService $service, int $id, int $sessionId, int $ingredientId): JsonResponse
    {
        $bar = Bar::findOrFail($id);
        if ($request->user()->cannot('manageShelf', $bar)) {
            abort(403);
        }

        if (!Ingredient::where('bar_id', $bar->id)->where('id', $ingredientId)->exists()) {
            return response()->json(['message' => 'The ingredient was not found'], 404);
        }

        return $this->respond(fn (): JsonResponse => response()->json([
            'data' => InventoryPresenter::session($service->recordCount(new RecordCountCommand(
                barId: $bar->id,
                sessionId: $sessionId,
                ingredientId: $ingredientId,
                quantity: (float) $request->input('quantity'),
                units: (string) $request->input('units'),
                bottleCount: $request->input('bottle_count') === null ? null : (int) $request->input('bottle_count'),
            ))),
        ]));
    }

    #[OAT\Post(path: '/bars/{id}/counting-sessions/{sessionId}/close', tags: ['Bar inventory'], operationId: 'closeCountingSession', summary: 'Close counting session', description: 'Closes the session and returns the variance report', parameters: [
        new BAO\Parameters\DatabaseIdParameter(),
        new OAT\Parameter(name: 'sessionId', in: 'path', required: true, schema: new OAT\Schema(type: 'integer')),
    ])]
    #[OAT\Response(response: 200, description: 'Successful response')]
    #[BAO\NotAuthorizedResponse]
    #[BAO\NotFoundResponse]
    public function close(Request $request, CountingSessionService $service, int $id, int $sessionId): JsonResponse
    {
        $bar = Bar::findOrFail($id);
        if ($request->user()->cannot('manageShelf', $bar)) {
            abort(403);
        }

        return $this->respond(fn (): JsonResponse => response()->json([
            'data' => InventoryPresenter::varianceReport($service->closeSession(new BarId($bar->id), new CountingSessionId($sessionId))),
        ]));
    }

    #[OAT\Delete(path: '/bars/{id}/counting-sessions/{sessionId}', tags: ['Bar inventory'], operationId: 'deleteCountingSession', summary: 'Delete counting session', description: 'Deletes an open counting session without generating a variance report', parameters: [
        new BAO\Parameters\DatabaseIdParameter(),
        new OAT\Parameter(name: 'sessionId', in: 'path', required: true, schema: new OAT\Schema(type: 'integer')),
    ])]
    #[OAT\Response(response: 204, description: 'Successful response')]
    #[BAO\NotAuthorizedResponse]
    #[BAO\NotFoundResponse]
    public function destroy(Request $request, CountingSessionService $service, int $id, int $sessionId): JsonResponse
    {
        $bar = Bar::findOrFail($id);
        if ($request->user()->cannot('manageShelf', $bar)) {
            abort(403);
        }

        return $this->respond(function () use ($service, $bar, $sessionId): JsonResponse {
            $service->deleteSession(new BarId($bar->id), new CountingSessionId($sessionId));

            return response()->json(null, 204);
        });
    }
}

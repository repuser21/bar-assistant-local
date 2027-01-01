<?php

declare(strict_types=1);

namespace Kami\Cocktail\Infrastructure;

use DateTimeImmutable;
use BarAssistant\Domain\Bar\BarId;
use Illuminate\Support\Facades\DB;
use BarAssistant\Domain\Common\Unit;
use BarAssistant\Domain\Bar\StockLevel;
use BarAssistant\Domain\Bar\CountingSession;
use BarAssistant\Domain\Bar\CountingSessionId;
use BarAssistant\Domain\Bar\CountingSessionItem;
use BarAssistant\Domain\Ingredient\IngredientId;
use BarAssistant\Domain\Bar\CountingSessionStatus;
use Kami\Cocktail\Models\CountingSession as Model;
use BarAssistant\Domain\Bar\CountingSessionRepository;
use Kami\Cocktail\Models\CountingSessionItem as ItemModel;

final class EloquentCountingSessionRepository implements CountingSessionRepository
{
    public function save(CountingSession $session): CountingSession
    {
        return DB::transaction(function () use ($session): CountingSession {
            $model = Model::findOrNew($session->getId()?->value);
            $model->bar_id = $session->getBarId()->value;
            $model->name = $session->getName();
            $model->status = $session->getStatus()->value;
            $model->started_at = $session->getStartedAt();
            $model->closed_at = $session->getClosedAt();
            $model->save();

            $model->items()->delete();
            foreach ($session->getItems() as $item) {
                $itemModel = new ItemModel();
                $itemModel->counting_session_id = $model->id;
                $itemModel->ingredient_id = $item->ingredientId->value;
                $itemModel->opening_quantity = $item->openingLevel->quantity;
                $itemModel->opening_units = $item->openingLevel->units->value;
                $itemModel->opening_bottle_count = $item->openingLevel->bottleCount;
                $itemModel->closing_quantity = $item->closingLevel?->quantity;
                $itemModel->closing_units = $item->closingLevel?->units->value;
                $itemModel->closing_bottle_count = $item->closingLevel?->bottleCount;
                $itemModel->save();
            }

            $model->load('items');

            return $this->map($model);
        });
    }

    public function findById(CountingSessionId $id): ?CountingSession
    {
        $model = Model::with('items')->find($id->value);

        return $model === null ? null : $this->map($model);
    }

    public function findOpenByBarId(BarId $barId): ?CountingSession
    {
        $model = Model::with('items')
            ->where('bar_id', $barId->value)
            ->where('status', CountingSessionStatus::Open->value)
            ->first();

        return $model === null ? null : $this->map($model);
    }

    public function findByBarId(BarId $barId): array
    {
        $sessions = [];
        foreach (Model::with('items')->where('bar_id', $barId->value)->orderByDesc('started_at')->orderByDesc('id')->get() as $model) {
            $sessions[] = $this->map($model);
        }

        return $sessions;
    }

    public function delete(CountingSessionId $id): void
    {
        DB::transaction(function () use ($id): void {
            $model = Model::find($id->value);
            if ($model !== null) {
                $model->items()->delete();
                $model->delete();
            }
        });
    }

    private function map(Model $model): CountingSession
    {
        $items = [];
        /** @var ItemModel $itemModel */
        foreach ($model->items as $itemModel) {
            $closing = null;
            if ($itemModel->closing_quantity !== null && $itemModel->closing_units !== null) {
                $closing = StockLevel::create(
                    quantity: (float) $itemModel->closing_quantity,
                    units: Unit::from($itemModel->closing_units),
                    bottleCount: $itemModel->closing_bottle_count,
                );
            }

            $items[] = new CountingSessionItem(
                ingredientId: new IngredientId($itemModel->ingredient_id),
                openingLevel: StockLevel::create(
                    quantity: (float) $itemModel->opening_quantity,
                    units: Unit::from($itemModel->opening_units),
                    bottleCount: $itemModel->opening_bottle_count,
                ),
                closingLevel: $closing,
            );
        }

        $session = CountingSession::restore(
            barId: new BarId($model->bar_id),
            name: $model->name,
            startedAt: DateTimeImmutable::createFromInterface($model->started_at),
            closedAt: $model->closed_at === null ? null : DateTimeImmutable::createFromInterface($model->closed_at),
            items: $items,
            status: CountingSessionStatus::from($model->status),
        );

        return $session->setId(new CountingSessionId($model->id));
    }
}

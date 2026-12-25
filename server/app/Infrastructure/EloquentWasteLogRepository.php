<?php

declare(strict_types=1);

namespace Kami\Cocktail\Infrastructure;

use DateTimeImmutable;
use BarAssistant\Domain\Bar\BarId;
use BarAssistant\Domain\Common\Unit;
use BarAssistant\Domain\Bar\WasteLog;
use BarAssistant\Domain\Bar\StockLevel;
use BarAssistant\Domain\Bar\WasteLogId;
use Kami\Cocktail\Models\WasteLog as Model;
use BarAssistant\Domain\Bar\WasteLogRepository;
use BarAssistant\Domain\Ingredient\IngredientId;

final class EloquentWasteLogRepository implements WasteLogRepository
{
    public function save(WasteLog $wasteLog): WasteLog
    {
        $model = Model::findOrNew($wasteLog->getId()?->value);
        $model->bar_id = $wasteLog->getBarId()->value;
        $model->ingredient_id = $wasteLog->getIngredientId()->value;
        $model->quantity = $wasteLog->getAmount()->quantity;
        $model->quantity_units = $wasteLog->getAmount()->units->value;
        $model->bottle_count = $wasteLog->getAmount()->bottleCount;
        $model->reason = $wasteLog->getReason();
        $model->category = $wasteLog->getCategory()->value;
        $model->notes = $wasteLog->getNotes();
        $model->created_at = $wasteLog->getCreatedAt();
        $model->save();

        return $this->map($model);
    }

    public function findByBarId(BarId $barId): array
    {
        return $this->mapMany(
            Model::where('bar_id', $barId->value)->orderByDesc('created_at')->orderByDesc('id')->get()->all()
        );
    }

    public function findByBarIdAndDateRange(BarId $barId, DateTimeImmutable $from, DateTimeImmutable $to): array
    {
        return $this->mapMany(
            Model::where('bar_id', $barId->value)
                ->where('created_at', '>=', $from)
                ->where('created_at', '<=', $to)
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->get()
                ->all()
        );
    }

    /**
     * @param Model[] $models
     * @return WasteLog[]
     */
    private function mapMany(array $models): array
    {
        return array_map(fn (Model $model): WasteLog => $this->map($model), $models);
    }

    private function map(Model $model): WasteLog
    {
        return WasteLog::create(
            barId: new BarId($model->bar_id),
            ingredientId: new IngredientId($model->ingredient_id),
            amount: StockLevel::create(
                quantity: (float) $model->quantity,
                units: Unit::from($model->quantity_units),
                bottleCount: $model->bottle_count,
            ),
            reason: $model->reason,
            category: $model->category,
            notes: $model->notes,
            createdAt: DateTimeImmutable::createFromInterface($model->created_at),
        )->setId(new WasteLogId($model->id));
    }
}

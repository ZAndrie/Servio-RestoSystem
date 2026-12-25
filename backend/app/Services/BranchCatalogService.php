<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\BranchMenuItem;
use App\Models\MenuItem;
use Illuminate\Support\Collection;

class BranchCatalogService
{
    public function isDefaultBranch(?int $branchId): bool
    {
        if ($branchId === null) {
            return true;
        }

        return (int) $branchId === (int) Branch::defaultBranch()->id;
    }

    /**
     * Apply per-branch price, availability, and daily stock overrides onto MenuItem models in memory.
     *
     * @param  Collection<int, MenuItem>  $items
     * @return Collection<int, MenuItem>
     */
    public function applyOverrides(Collection $items, ?int $branchId): Collection
    {
        if ($items->isEmpty() || $this->isDefaultBranch($branchId)) {
            return $items;
        }

        $overrides = BranchMenuItem::query()
            ->where('branch_id', $branchId)
            ->whereIn('menu_item_id', $items->pluck('id')->all())
            ->get()
            ->keyBy('menu_item_id');

        foreach ($items as $item) {
            /** @var BranchMenuItem|null $override */
            $override = $overrides->get($item->id);
            if (! $override) {
                if ($item->default_daily_stock !== null) {
                    $item->daily_stock = (int) $item->default_daily_stock;
                    $item->is_available = (int) $item->default_daily_stock > 0;
                }

                continue;
            }

            if ($override->price !== null) {
                $item->price = $override->price;
            }
            if ($override->is_available !== null) {
                $item->is_available = (bool) $override->is_available;
            }
            // Note: override columns may intentionally store null (unlimited) once explicitly managed per branch.
            $item->daily_stock = $override->daily_stock;
            $item->default_daily_stock = $override->default_daily_stock;
            if ($override->low_stock_threshold !== null) {
                $item->low_stock_threshold = (int) $override->low_stock_threshold;
            }
        }

        return $items;
    }

    /**
     * Apply override onto a single MenuItem instance for API responses.
     */
    public function applyOverride(MenuItem $item, ?int $branchId): MenuItem
    {
        $this->applyOverrides(collect([$item]), $branchId);

        return $item;
    }

    /**
     * Find or initialize a BranchMenuItem override row for a secondary branch, locking it for update inside transactions.
     */
    public function lockOrCreateOverride(MenuItem $baseItem, int $branchId): BranchMenuItem
    {
        /** @var BranchMenuItem|null $existing */
        $existing = BranchMenuItem::query()
            ->where('branch_id', $branchId)
            ->where('menu_item_id', $baseItem->id)
            ->lockForUpdate()
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        $initialStock = $baseItem->default_daily_stock ?? $baseItem->daily_stock;
        $initialAvailable = $baseItem->default_daily_stock !== null
            ? ($initialStock !== null && $initialStock > 0)
            : (bool) $baseItem->is_available;

        return BranchMenuItem::query()->create([
            'branch_id' => $branchId,
            'menu_item_id' => $baseItem->id,
            'price' => null,
            'is_available' => $initialAvailable,
            'daily_stock' => $initialStock,
            'default_daily_stock' => $baseItem->default_daily_stock,
            'low_stock_threshold' => $baseItem->low_stock_threshold,
        ]);
    }
}

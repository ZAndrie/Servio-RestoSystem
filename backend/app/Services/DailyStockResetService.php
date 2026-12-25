<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\BranchMenuItem;
use App\Models\MenuItem;
use App\Models\StoreSetting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DailyStockResetService
{
    public function todayManilaDate(): string
    {
        $timezone = (string) config('app.timezone', 'Asia/Manila');

        return Carbon::now($timezone)->toDateString();
    }

    /**
     * Automatically reset tracked dishes once per Manila calendar day when a new operating day begins.
     */
    public function ensureResetForToday(?int $branchId = null): int
    {
        $today = $this->todayManilaDate();
        $defaultBranch = Branch::defaultBranch();

        if ($branchId === null || $branchId === (int) $defaultBranch->id) {
            $settings = StoreSetting::current();
            $lastReset = $settings->last_stock_reset_date?->toDateString();

            if ($lastReset === $today) {
                return 0;
            }

            return DB::transaction(function () use ($today, $defaultBranch): int {
                /** @var StoreSetting|null $lockedSettings */
                $lockedSettings = StoreSetting::query()->whereKey(1)->lockForUpdate()->first();
                if ($lockedSettings === null) {
                    $lockedSettings = StoreSetting::current();
                }

                $lockedDate = $lockedSettings->last_stock_reset_date?->toDateString();
                if ($lockedDate === $today) {
                    return 0;
                }

                // Initialize baseline date without overwriting mid-day stock edits on first boot.
                if ($lockedDate === null) {
                    $lockedSettings->update(['last_stock_reset_date' => $today]);
                    $defaultBranch->update(['last_stock_reset_date' => $today]);

                    return 0;
                }

                if ($lockedDate < $today) {
                    $updated = $this->applyResetToTrackedItems();
                    $lockedSettings->update(['last_stock_reset_date' => $today]);
                    $defaultBranch->update(['last_stock_reset_date' => $today]);

                    return $updated;
                }

                return 0;
            });
        }

        return DB::transaction(function () use ($branchId, $today): int {
            /** @var Branch|null $lockedBranch */
            $lockedBranch = Branch::query()->whereKey($branchId)->lockForUpdate()->first();
            if ($lockedBranch === null) {
                return 0;
            }

            $lockedDate = $lockedBranch->last_stock_reset_date?->toDateString();
            if ($lockedDate === $today) {
                return 0;
            }

            if ($lockedDate === null) {
                $lockedBranch->update(['last_stock_reset_date' => $today]);

                return 0;
            }

            if ($lockedDate < $today) {
                $updated = $this->applyResetToBranchItems($lockedBranch->id);
                $lockedBranch->update(['last_stock_reset_date' => $today]);

                return $updated;
            }

            return 0;
        });
    }

    /**
     * Refill all dishes that have an opening default_daily_stock configured.
     */
    public function resetAllTracked(?int $branchId = null): int
    {
        $today = $this->todayManilaDate();
        $defaultBranch = Branch::defaultBranch();

        if ($branchId === null || $branchId === (int) $defaultBranch->id) {
            return DB::transaction(function () use ($today, $defaultBranch): int {
                $settings = StoreSetting::current();
                /** @var StoreSetting|null $lockedSettings */
                $lockedSettings = StoreSetting::query()->whereKey($settings->id)->lockForUpdate()->first();

                $updated = $this->applyResetToTrackedItems();

                if ($lockedSettings !== null) {
                    $lockedSettings->update(['last_stock_reset_date' => $today]);
                }
                $defaultBranch->update(['last_stock_reset_date' => $today]);

                return $updated;
            });
        }

        return DB::transaction(function () use ($branchId, $today): int {
            /** @var Branch|null $lockedBranch */
            $lockedBranch = Branch::query()->whereKey($branchId)->lockForUpdate()->first();
            if ($lockedBranch === null) {
                return 0;
            }

            $updated = $this->applyResetToBranchItems($lockedBranch->id);
            $lockedBranch->update(['last_stock_reset_date' => $today]);

            return $updated;
        });
    }

    /**
     * Refill tracked opening stock across the default branch and all active secondary branches.
     */
    public function resetAllBranches(): int
    {
        $totalUpdated = $this->resetAllTracked(null);

        $secondaryBranchIds = Branch::query()
            ->where('is_default', false)
            ->where('is_active', true)
            ->pluck('id');

        foreach ($secondaryBranchIds as $branchId) {
            $totalUpdated += $this->resetAllTracked((int) $branchId);
        }

        return $totalUpdated;
    }

    private function applyResetToTrackedItems(): int
    {
        $trackedItems = MenuItem::query()
            ->whereNotNull('default_daily_stock')
            ->lockForUpdate()
            ->get();

        $updated = 0;
        foreach ($trackedItems as $item) {
            $targetStock = (int) $item->default_daily_stock;
            $shouldBeAvailable = $targetStock > 0;

            if ($item->daily_stock !== $targetStock || (bool) $item->is_available !== $shouldBeAvailable) {
                $item->update([
                    'daily_stock' => $targetStock,
                    'is_available' => $shouldBeAvailable,
                ]);
                $updated++;
            }
        }

        return $updated;
    }

    private function applyResetToBranchItems(int $branchId): int
    {
        $overrides = BranchMenuItem::query()
            ->where('branch_id', $branchId)
            ->whereNotNull('default_daily_stock')
            ->lockForUpdate()
            ->get();

        $updated = 0;
        foreach ($overrides as $override) {
            $targetStock = (int) $override->default_daily_stock;
            $shouldBeAvailable = $targetStock > 0;

            if ($override->daily_stock !== $targetStock || (bool) $override->is_available !== $shouldBeAvailable) {
                $override->update([
                    'daily_stock' => $targetStock,
                    'is_available' => $shouldBeAvailable,
                ]);
                $updated++;
            }
        }

        return $updated;
    }
}

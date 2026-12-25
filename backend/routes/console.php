<?php

use App\Models\Category;
use App\Models\MenuItem;
use App\Models\Table;
use App\Models\User;
use App\Services\DailyStockResetService;
use Database\Seeders\MenuSeeder;
use Database\Seeders\SystemAdminSeeder;
use Database\Seeders\TableSeeder;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('servio:ensure-system-admin', function () {
    $before = User::query()->where('is_owner', true)->count();
    $this->call(SystemAdminSeeder::class);
    $email = strtolower(trim((string) config('servio.system_admin.email', '')));

    if ($email !== '' && ! (str_starts_with($email, '<') && str_ends_with($email, '>'))) {
        $owner = User::query()->where('email', $email)->where('is_owner', true)->first();
        if ($owner) {
            $action = $before === 0 ? 'created' : 'synced';
            $this->info("System Admin (Super Admin) {$action}: {$owner->email}");

            return self::SUCCESS;
        }
    }

    $this->warn('SYSTEM_ADMIN_EMAIL / SYSTEM_ADMIN_PASSWORD are not set in .env (skipping).');

    return self::SUCCESS;
})->purpose('Provision or sync the System Admin (Super Admin) account from untracked .env credentials');

Artisan::command('servio:seed-if-empty', function () {
    $this->call(SystemAdminSeeder::class);

    $seededAny = false;

    if (! Table::query()->exists()) {
        $this->call(TableSeeder::class);
        $seededAny = true;
    }

    if (! Category::query()->exists() && ! MenuItem::query()->exists()) {
        $this->call(MenuSeeder::class);
        $seededAny = true;
    }

    $this->info(
        $seededAny
            ? 'Seeded starter dining tables and/or menu catalog.'
            : 'Starter tables/menu already exist (skipping initial seeding).'
    );

    return self::SUCCESS;
})->purpose('Seed starter dining tables and menu catalog once when the database is empty');

Artisan::command('servio:reset-daily-stock {--branch=}', function (DailyStockResetService $resetService) {
    $branchOption = $this->option('branch');
    if ($branchOption !== null && $branchOption !== '') {
        $count = $resetService->resetAllTracked((int) $branchOption);
        $this->info("Daily stock reset complete for branch #{$branchOption} ({$count} dish(es) updated).");

        return self::SUCCESS;
    }

    $count = $resetService->resetAllBranches();
    $this->info("Daily stock reset complete across active branches ({$count} dish entry/entries updated).");

    return self::SUCCESS;
})->purpose('Refill all menu items with an opening default_daily_stock amount');

Schedule::command('servio:reset-daily-stock')
    ->dailyAt('05:00')
    ->timezone((string) config('app.timezone', 'Asia/Manila'));

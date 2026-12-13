<?php

use App\Models\User;
use Database\Seeders\SystemAdminSeeder;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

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

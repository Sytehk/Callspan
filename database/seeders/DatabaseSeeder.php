<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            PermissionSeeder::class,
            ThemeSeeder::class,
            CampaignTemplateSeeder::class,
            PricingRuleSeeder::class,
            LanguageSeeder::class,
        ]);

        $this->createAdmin();

        // To seed test users for local development, run: php artisan db:seed --class=TestUsersSeeder
    }

    /**
     * The first admin account, from ADMIN_NAME / ADMIN_EMAIL / ADMIN_PASSWORD
     * in .env. Skipped when ADMIN_EMAIL or ADMIN_PASSWORD is empty, and never
     * touches an account that already exists.
     */
    private function createAdmin(): void
    {
        $email = env('ADMIN_EMAIL');
        $password = env('ADMIN_PASSWORD');

        if (! $email || ! $password) {
            $this->command?->warn('ADMIN_EMAIL or ADMIN_PASSWORD is empty in .env, so no admin account was created.');

            return;
        }

        if (User::where('email', $email)->exists()) {
            return;
        }

        $admin = User::create([
            'name' => env('ADMIN_NAME') ?: 'Admin',
            'email' => $email,
            'password' => $password,
            'status' => 'active',
            'credit_balance' => 0,
        ]);

        // Not in $fillable, so set directly.
        $admin->email_verified_at = now();
        $admin->save();

        $admin->assignRole(Role::ADMIN);

        $this->command?->info("Admin account created: {$email}");
    }
}

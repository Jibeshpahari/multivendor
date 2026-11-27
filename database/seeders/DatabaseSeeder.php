<?php

namespace Database\Seeders;

use App\Models\User;
use Database\Seeders\Admin\SiteSettingSeeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();
        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        $this->call([
            AdminSeeder::class,
            UserSeeder::class,
            VendorSeeder::class,
            CategorySeeder::class,
            TaskNoteSeeder::class,
            SiteSettingSeeder::class,
        ]);

        if (file_exists(\App\Services\TaskNoteBackup::path())) {
            app(\App\Services\TaskNoteBackup::class)->import();
        }
    }
}

<?php

namespace Database\Seeders\Admin;

use App\Models\Admin\SiteSetting;
use Illuminate\Database\Seeder;

class SiteSettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            ['key' => 'site_name',    'value' => config('app.name', 'Multivendor'), 'type' => 'string', 'group' => 'identity'],
            ['key' => 'site_email',   'value' => 'admin@example.com',               'type' => 'string', 'group' => 'identity'],
            ['key' => 'site_phone',   'value' => '',                                'type' => 'string', 'group' => 'identity'],
            ['key' => 'site_address', 'value' => '',                                'type' => 'string', 'group' => 'address'],
        ];

        foreach ($settings as $s) {
            SiteSetting::updateOrCreate(['key' => $s['key']], $s);
        }
    }
}

<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            'farm_name' => 'Agro Firm',
            'address' => '',
            'phone' => '',
            'receipt_footer' => '',
            'voucher_default_days' => '90',
            'vaccine_reminder_days' => '3',
        ];

        foreach ($defaults as $key => $value) {
            Setting::query()->firstOrCreate(
                ['key' => $key],
                ['value' => $value],
            );
        }
    }
}

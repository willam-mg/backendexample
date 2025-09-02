<?php

namespace Database\Seeders;

use App\Enums\SystemSettingKeyEnum;
use App\Models\Cashier;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Event\Telemetry\System;

class SystemSettingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        SystemSetting::create([
            'key' => SystemSettingKeyEnum::SHOW_BALANCE->value,
            'value' => true,
            'module' => 'global',
            'is_editable' => true
        ]);
    }
}

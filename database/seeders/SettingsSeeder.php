<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Setting;

class SettingsSeeder extends Seeder
{
    public function run()
    {
        // Store Identity
        Setting::setValue('store_name', 'KasirNanang');
        Setting::setValue('store_address', 'Jl. Binjai Baru No. 123');
        Setting::setValue('store_phone', '081234567890');

        // Receipt Settings
        Setting::setValue('receipt_header', 'Selamat Datang di KasirNanang');
        Setting::setValue('receipt_footer', 'Terima Kasih atas Kunjungan Anda');
    }
}

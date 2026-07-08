<?php

namespace Database\Seeders;

use App\Models\GeneralSetting;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        User::factory()->create([
            'name' => 'Admin',
            'email' => 'admin@sajian.test',
            'password' => bcrypt('password'),
        ]);

        GeneralSetting::set('store_name', 'Sajian');
        GeneralSetting::set('store_tagline', '');
        GeneralSetting::set('store_address', '');
        GeneralSetting::set('store_phone', '');
        GeneralSetting::set('store_logo', '');
        GeneralSetting::set('whatsapp_number', '');

        $this->call([
            CategorySeeder::class,
            ProductSeeder::class,
        ]);
    }
}

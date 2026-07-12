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
        GeneralSetting::set('store_tagline', null);
        GeneralSetting::set('store_address', null);
        GeneralSetting::set('store_phone', null);
        GeneralSetting::set('store_logo', null);
        GeneralSetting::set('whatsapp_number', null);
        GeneralSetting::set('on_boarding', null);

        $this->call([
            CategorySeeder::class,
            ProductSeeder::class,
        ]);
    }
}

<?php

namespace Database\Seeders;

use App\Models\Location;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Lokasi default kantor: Pengadilan Agama Gunung Sugih (dapat diubah Admin kapan saja)
        Location::firstOrCreate(
            ['name' => 'Pengadilan Agama Gunung Sugih'],
            [
                'address' => 'Jl. Negara No. 99, Gunung Sugih Raya, Kec. Gunung Sugih, Kab. Lampung Tengah, Lampung 34161',
                'latitude' => -4.9958059,
                'longitude' => 105.2117087,
                'radius_meters' => 150,
                'target_category' => Location::CATEGORY_ALL,
                'is_active' => true,
            ]
        );

        // 2. Jadwal default yang bebas diubah Admin kapan saja
        Schedule::firstOrCreate(
            ['name' => 'Reguler Pos Bakum'],
            [
                'target_category' => User::CATEGORY_POS_BAKUM,
                'check_in_time' => '08:00',
                'check_out_time' => '16:00',
                'late_tolerance_minutes' => 0,
                'work_days' => [1, 2, 3, 4, 5],
                'is_default' => true,
                'is_active' => true,
            ]
        );

        Schedule::firstOrCreate(
            ['name' => 'Reguler Outsourcing'],
            [
                'target_category' => User::CATEGORY_OUTSOURCING,
                'check_in_time' => '07:30',
                'check_out_time' => '16:00',
                'late_tolerance_minutes' => 0,
                'work_days' => [1, 2, 3, 4, 5, 6],
                'is_default' => true,
                'is_active' => true,
            ]
        );

        // 3. Akun Admin default
        User::firstOrCreate(
            ['email' => 'admin@absensi.local'],
            [
                'name' => 'Administrator',
                'password' => Hash::make('admin123'),
                'role' => User::ROLE_ADMIN,
                'category' => null,
                'status' => User::STATUS_APPROVED,
                'approved_at' => now(),
            ]
        );
    }
}

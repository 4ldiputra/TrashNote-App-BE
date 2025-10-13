<?php
// database/seeders/DatabaseSeeder.php

namespace Database\Seeders;

use App\Models\User;
use App\Models\BillingPeriod;
use App\Models\Schedule;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Create admin user
        User::create([
            'name' => 'Administrator',
            'email' => 'admin@iuransampah.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
        ]);

        // Create sample users
        $users = [
            ['name' => 'Budi Santoso', 'email' => 'budi@email.com', 'phone' => '081234567890', 'address' => 'Jl. Merdeka No. 1', 'rt_rw' => 'RT 01/RW 01'],
            ['name' => 'Siti Aminah', 'email' => 'siti@email.com', 'phone' => '081234567891', 'address' => 'Jl. Merdeka No. 2', 'rt_rw' => 'RT 01/RW 01'],
            ['name' => 'Agus Prayitno', 'email' => 'agus@email.com', 'phone' => '081234567892', 'address' => 'Jl. Merdeka No. 3', 'rt_rw' => 'RT 02/RW 01'],
            ['name' => 'Rina Dewi', 'email' => 'rina@email.com', 'phone' => '081234567893', 'address' => 'Jl. Merdeka No. 4', 'rt_rw' => 'RT 02/RW 01'],
            ['name' => 'Dedi Kurniawan', 'email' => 'dedi@email.com', 'phone' => '081234567894', 'address' => 'Jl. Merdeka No. 5', 'rt_rw' => 'RT 03/RW 02'],
        ];

        foreach ($users as $userData) {
            User::create(array_merge($userData, [
                'password' => Hash::make('password'),
                'role' => 'user',
            ]));
        }

        // Create billing periods
        $billingPeriods = [
            ['month' => 8, 'year' => 2025, 'amount' => 25000, 'due_date' => '2025-08-31', 'description' => 'Iuran sampah Agustus 2025'],
            ['month' => 9, 'year' => 2025, 'amount' => 25000, 'due_date' => '2025-09-30', 'description' => 'Iuran sampah September 2025'],
        ];

        foreach ($billingPeriods as $period) {
            BillingPeriod::create($period);
        }

        // Create schedules
        $schedules = [
            ['area' => 'RT 01/RW 01', 'pickup_day' => 'Senin', 'pickup_time' => '07:00', 'description' => 'Pengangkutan rutin', 'is_active' => true],
            ['area' => 'RT 02/RW 01', 'pickup_day' => 'Senin', 'pickup_time' => '08:00', 'description' => 'Pengangkutan rutin', 'is_active' => true],
            ['area' => 'RT 03/RW 02', 'pickup_day' => 'Selasa', 'pickup_time' => '07:00', 'description' => 'Pengangkutan rutin', 'is_active' => true],
            ['area' => 'RT 01/RW 01', 'pickup_day' => 'Kamis', 'pickup_time' => '07:00', 'description' => 'Pengangkutan tambahan', 'is_active' => true],
            ['area' => 'RT 02/RW 01', 'pickup_day' => 'Kamis', 'pickup_time' => '08:00', 'description' => 'Pengangkutan tambahan', 'is_active' => true],
        ];

        foreach ($schedules as $schedule) {
            Schedule::create($schedule);
        }
    }
}

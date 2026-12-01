<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Akun Admin (Akses Penuh)
        User::firstOrCreate(
            ['email' => 'admin@gudang.com'],
            [
                'name' => 'Administrator',
                'role' => 'admin',
                'password' => Hash::make('password'),
                'is_approved' => true,
            ]
        );

        // 2. Akun Warehouse Manager (Kepala Gudang)
        User::firstOrCreate(
            ['email' => 'manager@gudang.com'],
            [
                'name' => 'Manager Gudang',
                'role' => 'manager',
                'password' => Hash::make('password'),
                'is_approved' => true,
            ]
        );

        // 3. Akun Staff Gudang (Pekerja)
        User::firstOrCreate(
            ['email' => 'staff@gudang.com'],
            [
                'name' => 'Staff Gudang 1',
                'role' => 'staff',
                'password' => Hash::make('password'),
                'is_approved' => true,
            ]
        );

        User::firstOrCreate(
            ['email' => 'staff2@gudang.com'],
            [
                'name' => 'Staff Gudang 2',
                'role' => 'staff',
                'password' => Hash::make('password'),
                'is_approved' => true,
            ]
        );

        // 4. Akun Supplier (Contoh Mitra)
        User::firstOrCreate(
            ['email' => 'supplier@pt.com'],
            [
                'name' => 'PT Supplier Jaya',
                'role' => 'supplier',
                'password' => Hash::make('password'),
                'is_approved' => true,
            ]
        );
    }
}
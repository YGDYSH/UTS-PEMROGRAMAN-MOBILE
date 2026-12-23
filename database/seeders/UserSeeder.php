<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Seed akun admin, user demo, dan beberapa pengguna contoh.
     */
    public function run(): void
    {
        $defaultPassword = Hash::make('password');
        $superadminPassword = Hash::make((string) env('SUPERADMIN_PASSWORD', 'password'));

        $users = [
            ['name' => 'Rina Pratiwi', 'email' => 'rina.pratiwi@example.com', 'role' => 'user', 'is_active' => true, 'days_ago' => 2],
            ['name' => 'BugarKu Admin', 'email' => 'admin@bugarku.id', 'role' => 'admin', 'is_active' => true, 'days_ago' => 5],
            ['name' => 'Budi Santoso', 'email' => 'budi.santoso@example.com', 'role' => 'user', 'is_active' => true, 'days_ago' => 8],
            ['name' => 'Siti Aminah', 'email' => 'siti.aminah@example.com', 'role' => 'user', 'is_active' => true, 'days_ago' => 11],
            ['name' => 'Andi Wijaya', 'email' => 'andi.wijaya@example.com', 'role' => 'user', 'is_active' => false, 'days_ago' => 14],
            ['name' => 'Dewi Lestari', 'email' => 'dewi.lestari@example.com', 'role' => 'user', 'is_active' => true, 'days_ago' => 18],
            ['name' => 'Rizky Pratama', 'email' => 'rizky.pratama@example.com', 'role' => 'user', 'is_active' => true, 'days_ago' => 21],
            ['name' => 'Nurul Hidayah', 'email' => 'nurul.hidayah@example.com', 'role' => 'user', 'is_active' => false, 'days_ago' => 26],
            ['name' => 'Fajar Nugroho', 'email' => 'fajar.nugroho@example.com', 'role' => 'user', 'is_active' => true, 'days_ago' => 32],
            ['name' => 'Albert.david', 'email' => 'albert.david@adminbugarku.id', 'password' => $superadminPassword, 'role' => 'superadmin', 'is_active' => true, 'days_ago' => 40],
        ];

        foreach ($users as $seed) {
            $user = User::firstOrNew(['email' => $seed['email']]);

            $user->forceFill([
                'name' => $seed['name'],
                'email' => $seed['email'],
                'email_verified_at' => $user->email_verified_at ?? now(),
                'password' => $seed['password'] ?? $defaultPassword,
                'role' => $seed['role'],
                'is_active' => $seed['is_active'],
                'created_at' => $user->created_at ?? now()->subDays($seed['days_ago']),
                'updated_at' => now(),
            ]);

            $user->save();
        }
    }
}

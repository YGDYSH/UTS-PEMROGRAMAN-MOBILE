<?php

namespace Database\Seeders;

use App\Models\Equipment;
use Illuminate\Database\Seeder;

class EquipmentSeeder extends Seeder
{
    /**
     * Seed master data peralatan olahraga.
     */
    public function run(): void
    {
        $items = [
            [
                'name' => 'Tanpa Alat (Bodyweight)',
                'code' => 'bodyweight',
                'icon' => 'dumbbell',
                'description' => 'Gerakan latihan yang memanfaatkan berat tubuh sendiri tanpa alat khusus.',
            ],
            [
                'name' => 'Dumbbell Ringan (1-3 kg)',
                'code' => 'dumbbell_ringan',
                'icon' => 'dumbbell',
                'description' => 'Dumbbell ringan untuk latihan kekuatan pemula di rumah.',
            ],
            [
                'name' => 'Matras Olahraga',
                'code' => 'matras',
                'icon' => 'activity',
                'description' => 'Matras anti-slip untuk latihan lantai, peregangan, dan latihan inti.',
            ],
            [
                'name' => 'Resistance Band',
                'code' => 'resistance_band',
                'icon' => 'zap',
                'description' => 'Pita elastis untuk melatih kekuatan otot dengan beban ringan.',
            ],
            [
                'name' => 'Kursi Kokoh',
                'code' => 'kursi',
                'icon' => 'list',
                'description' => 'Kursi stabil untuk latihan duduk, push-up miring, dan latihan sendi.',
            ],
            [
                'name' => 'Gym Lengkap',
                'code' => 'gym_lengkap',
                'icon' => 'settings',
                'description' => 'Akses ke mesin dan beban lengkap di pusat kebugaran.',
            ],
        ];

        foreach ($items as $item) {
            Equipment::updateOrCreate(
                ['name' => $item['name']],
                $item
            );
        }
    }
}

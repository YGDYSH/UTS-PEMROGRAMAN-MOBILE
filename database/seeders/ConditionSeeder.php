<?php

namespace Database\Seeders;

use App\Models\JointCondition;
use Illuminate\Database\Seeder;

class ConditionSeeder extends Seeder
{
    /**
     * Seed master data kondisi tubuh / sendi.
     */
    public function run(): void
    {
        $items = [
            [
                'name' => 'Bebas Tekanan Lutut (Knee-Friendly)',
                'code' => 'knee_friendly',
                'description' => 'Gerakan aman untuk lutut yang sensitif atau dalam pemulihan cedera ringan.',
            ],
            [
                'name' => 'Ramah Punggung Bawah (Lower Back Safe)',
                'code' => 'lower_back_safe',
                'description' => 'Gerakan yang tidak membebani berlebihan pada punggung bawah.',
            ],
            [
                'name' => 'Ramah Pergelangan Tangan (Wrist Safe)',
                'code' => 'wrist_safe',
                'description' => 'Gerakan yang mengurangi tumpuan berat pada pergelangan tangan.',
            ],
            [
                'name' => 'Bebas Hentakan Tinggi (Low Impact)',
                'code' => 'low_impact',
                'description' => 'Gerakan tanpa lompatan agar nyaman bagi sendi.',
            ],
            [
                'name' => 'Nyeri Lutut Parah',
                'code' => 'severe_knee_pain',
                'description' => 'Kondisi nyeri lutut berat yang perlu menghindari gerakan bertumpu pada lutut.',
            ],
        ];

        foreach ($items as $item) {
            JointCondition::updateOrCreate(
                ['name' => $item['name']],
                $item
            );
        }
    }
}

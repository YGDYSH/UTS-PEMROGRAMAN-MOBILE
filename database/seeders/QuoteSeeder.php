<?php

namespace Database\Seeders;

use App\Models\Quote;
use Illuminate\Database\Seeder;

class QuoteSeeder extends Seeder
{
    /**
     * Seed kutipan motivasi harian.
     */
    public function run(): void
    {
        $items = [
            [
                'quote_text' => 'Konsistensi mengalahkan intensitas. Latihan 15 menit hari ini lebih berharga daripada rencana dua jam yang tertunda.',
                'author' => 'Coach BugarKu',
                'is_active' => true,
            ],
            [
                'quote_text' => 'Tubuhmu mendengarkan setiap langkah kecil yang kamu ambil hari ini. Mulailah pelan, tetap rutin.',
                'author' => 'Tim BugarKu',
                'is_active' => true,
            ],
            [
                'quote_text' => 'Tidak perlu sempurna untuk mulai. Cukup mulai untuk menjadi lebih kuat.',
                'author' => 'Coach BugarKu',
                'is_active' => true,
            ],
            [
                'quote_text' => 'Istirahat juga bagian dari latihan. Beri tubuhmu waktu pulih agar esok lebih bertenaga.',
                'author' => 'Tim BugarKu',
                'is_active' => true,
            ],
            [
                'quote_text' => 'Gerakan yang paling baik adalah gerakan yang benar-benar kamu lakukan hari ini.',
                'author' => 'Coach BugarKu',
                'is_active' => false,
            ],
        ];

        foreach ($items as $item) {
            Quote::updateOrCreate(
                ['quote_text' => $item['quote_text']],
                $item
            );
        }
    }
}

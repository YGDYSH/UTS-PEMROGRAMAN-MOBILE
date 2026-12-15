<?php

namespace Tests\Unit;

use App\Services\BmiService;
use PHPUnit\Framework\TestCase;

class BmiServiceTest extends TestCase
{
    public function test_asia_pacific_category_boundaries(): void
    {
        $service = new BmiService();

        // Menggunakan tinggi 100 cm (1.0 m) sehingga weight_kg == BMI persis
        $this->assertSame('Kurus', $service->calculate(18.4, 100)['category']);
        $this->assertSame('Normal', $service->calculate(18.5, 100)['category']);
        $this->assertSame('Normal', $service->calculate(25.0, 100)['category']);
        $this->assertSame('Gemuk', $service->calculate(25.1, 100)['category']);
        $this->assertSame('Gemuk', $service->calculate(27.0, 100)['category']);
        $this->assertSame('Obesitas', $service->calculate(27.1, 100)['category']);
    }

    public function test_ideal_weight_and_gauge_percentage_calculation(): void
    {
        $service = new BmiService();
        $result = $service->calculate(65.0, 170.0);

        $this->assertSame(22.5, $result['bmi']);
        $this->assertSame('Normal', $result['category']);
        $this->assertSame('bmi-normal', $result['badge_tone']);
        $this->assertSame(53.5, $result['min_ideal_weight']);
        $this->assertSame(72.3, $result['max_ideal_weight']);
        $this->assertSame(42.5, $result['gauge_percentage']);
    }
}

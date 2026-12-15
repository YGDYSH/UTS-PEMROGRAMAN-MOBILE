<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BmiCalculatorTest extends TestCase
{
    use RefreshDatabase;

    public function test_bmi_calculator_page_renders(): void
    {
        $response = $this->get(route('bmi'));

        $response->assertStatus(200);
        $response->assertViewHas('inputs');
        $response->assertViewHas('result', null);
    }

    public function test_bmi_calculation_returns_result_and_inputs(): void
    {
        $response = $this->post(route('bmi.calculate'), [
            'gender' => 'wanita',
            'age' => 24,
            'height' => 160,
            'weight' => 55,
        ]);

        $response->assertStatus(200);
        $response->assertViewHas('result', function (array $result) {
            return $result['bmi'] === 21.5 && $result['category'] === 'Normal';
        });
        $response->assertViewHas('inputs');
    }

    public function test_bmi_calculation_validates_ranges(): void
    {
        $response = $this->from(route('bmi'))->post(route('bmi.calculate'), [
            'gender' => 'pria',
            'age' => 15,      // min 18
            'height' => 90,   // min 100
            'weight' => 350,  // max 300
        ]);

        $response->assertRedirect(route('bmi'));
        $response->assertSessionHasErrors(['age', 'height', 'weight']);
    }
}

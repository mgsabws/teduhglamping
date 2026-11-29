<?php

namespace Tests\Feature;

use App\Models\Unit;
use Database\Seeders\UnitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UnitSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_rerunning_unit_seeder_preserves_stock_and_price(): void
    {
        Unit::create([
            'name' => 'Tenda Premium Glamping',
            'type' => 'glamping',
            'price' => 400000,
            'capacity' => 4,
            'stock' => 2,
        ]);

        (new UnitSeeder)->run();

        $unit = Unit::where('name', 'Tenda Premium Glamping')->firstOrFail();

        $this->assertSame(2, $unit->stock);
        $this->assertSame('400000.00', $unit->price);
        $this->assertSame('glamping', $unit->type);
    }
}

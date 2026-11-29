<?php

namespace Tests\Feature;

use App\Models\GlampingPackage;
use Database\Seeders\GlampingPackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GlampingPackageSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_rerunning_seeder_preserves_admin_package_changes(): void
    {
        $package = GlampingPackage::where('code', 'glamping_harian_6jam')->firstOrFail();
        $package->update([
            'name' => 'Paket harga khusus',
            'duration_hours' => 8,
            'price' => 275000,
            'is_active' => false,
            'sort_order' => 5,
        ]);

        (new GlampingPackageSeeder)->run();

        $package->refresh();

        $this->assertSame('Paket harga khusus', $package->name);
        $this->assertSame(8, $package->duration_hours);
        $this->assertSame('275000.00', $package->price);
        $this->assertFalse($package->is_active);
        $this->assertSame(2, GlampingPackage::query()->count());
    }
}

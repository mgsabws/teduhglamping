<?php

namespace Tests\Feature;

use App\Models\Visitor;
use Database\Seeders\VisitorSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VisitorSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitor_seeder_skips_non_local_environments(): void
    {
        $this->app['env'] = 'production';

        (new VisitorSeeder)->run();

        $this->assertDatabaseCount('visitors', 0);
    }

    public function test_rerunning_local_visitor_seeder_does_not_overwrite_existing_visitors(): void
    {
        $this->app['env'] = 'local';
        $visitor = Visitor::create([
            'name' => 'Nama Tamu Sebenarnya',
            'whatsapp_number' => '081234567890',
            'email' => 'real-guest@example.com',
        ]);

        (new VisitorSeeder)->run();

        $this->assertSame(2, Visitor::query()->count());
        $this->assertSame('Nama Tamu Sebenarnya', $visitor->fresh()->name);
        $this->assertSame('real-guest@example.com', $visitor->fresh()->email);
    }
}

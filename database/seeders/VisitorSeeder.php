<?php

namespace Database\Seeders;

use App\Models\Visitor;
use Illuminate\Database\Seeder;

class VisitorSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->isLocal()) {
            logger()->warning('VisitorSeeder dilewati di luar environment local.');

            return;
        }

        $visitors = [
            ['name' => 'Test Visitor', 'whatsapp_number' => '081234567890', 'email' => 'visitor@example.com'],
            ['name' => 'Admin', 'whatsapp_number' => '081234567891', 'email' => 'admin@example.com'],
        ];

        foreach ($visitors as $visitor) {
            Visitor::firstOrCreate(
                ['whatsapp_number' => $visitor['whatsapp_number']],
                $visitor,
            );
        }
    }
}

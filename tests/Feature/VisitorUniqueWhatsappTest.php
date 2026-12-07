<?php

namespace Tests\Feature;

use App\Models\Visitor;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VisitorUniqueWhatsappTest extends TestCase
{
    use RefreshDatabase;

    public function test_duplicate_whatsapp_number_is_rejected_at_database_level(): void
    {
        Visitor::create(['name' => 'Tamu Satu', 'whatsapp_number' => '628120000001']);

        $this->expectException(QueryException::class);

        Visitor::create(['name' => 'Tamu Dua', 'whatsapp_number' => '628120000001']);
    }

    public function test_multiple_null_whatsapp_rows_are_allowed(): void
    {
        // Walk-in POS membuat visitor tanpa nomor — harus tetap boleh banyak.
        Visitor::create(['name' => 'Walk-in A', 'whatsapp_number' => null]);
        Visitor::create(['name' => 'Walk-in B', 'whatsapp_number' => null]);

        $this->assertSame(2, Visitor::whereNull('whatsapp_number')->count());
    }
}

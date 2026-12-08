<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Services\ChatbotService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatbotContextTest extends TestCase
{
    use RefreshDatabase;

    public function test_business_context_includes_weekend_price(): void
    {
        Product::create([
            'name' => 'Tiket Weekend Chat',
            'category' => 'tiket_masuk',
            'price' => 5000,
            'weekend_price' => 10000,
            'type' => 'addon',
            'stock' => 10,
        ]);

        $service = app(ChatbotService::class);
        $method = new \ReflectionMethod($service, 'businessContext');
        $context = $method->invoke($service);

        $this->assertStringContainsString('Tiket Weekend Chat', $context);
        $this->assertStringContainsString('Harga weekend Jumat–Minggu: Rp 10.000', $context);
    }

    public function test_business_context_omits_weekend_note_when_not_set(): void
    {
        Product::create([
            'name' => 'Tiket Normal Chat',
            'category' => 'tiket_masuk',
            'price' => 5000,
            'type' => 'addon',
            'stock' => 10,
        ]);

        $service = app(ChatbotService::class);
        $method = new \ReflectionMethod($service, 'businessContext');
        $context = $method->invoke($service);

        $this->assertStringContainsString('Tiket Normal Chat', $context);
        $this->assertStringNotContainsString('Harga weekend', $context);
    }
}

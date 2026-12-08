<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Voucher;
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

    public function test_business_context_promotes_active_voucher_only(): void
    {
        Voucher::create([
            'code' => 'PROMOAKTIF',
            'type' => 'flat',
            'value' => 5000,
            'starts_at' => now('Asia/Jakarta')->subDay()->toDateString(),
            'ends_at' => now('Asia/Jakarta')->addDays(10)->toDateString(),
            'is_active' => true,
        ]);
        Voucher::create([
            'code' => 'PROMOLEWAT',
            'type' => 'flat',
            'value' => 5000,
            'starts_at' => now('Asia/Jakarta')->subDays(20)->toDateString(),
            'ends_at' => now('Asia/Jakarta')->subDay()->toDateString(),
            'is_active' => true,
        ]);
        Voucher::create([
            'code' => 'PROMONONAKTIF',
            'type' => 'flat',
            'value' => 5000,
            'starts_at' => now('Asia/Jakarta')->subDay()->toDateString(),
            'ends_at' => now('Asia/Jakarta')->addDays(10)->toDateString(),
            'is_active' => false,
        ]);

        $service = app(ChatbotService::class);
        $method = new \ReflectionMethod($service, 'businessContext');
        $context = $method->invoke($service);

        $this->assertStringContainsString('PROMOAKTIF', $context);
        $this->assertStringNotContainsString('PROMOLEWAT', $context);
        $this->assertStringNotContainsString('PROMONONAKTIF', $context);
    }
}

<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScrubSensitiveActivityLogPropertiesMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_migration_scrubs_existing_sensitive_properties_and_preserves_safe_data(): void
    {
        $log = ActivityLog::create([
            'ip' => '127.0.0.1',
            'method' => 'POST',
            'path' => 'api/reservations',
            'status' => 201,
            'properties' => [
                'visitor_name' => 'Budi Santoso',
                'order_code' => 'SIRES-ABCD1234',
                'nested' => [
                    'message' => 'Nomor pribadi 08123456789',
                    'history' => [['text' => 'rahasia']],
                    'safe' => 'dipertahankan',
                ],
                'visitor' => [
                    'name' => 'Budi Santoso',
                    'safe' => 'dipertahankan',
                ],
            ],
        ]);

        $migration = require database_path('migrations/2026_12_10_134352_scrub_sensitive_activity_log_properties.php');
        $migration->up();

        $properties = $log->refresh()->properties;

        $this->assertSame('[REDACTED]', $properties['visitor_name']);
        $this->assertSame('[REDACTED]', $properties['nested']['message']);
        $this->assertSame('[REDACTED]', $properties['nested']['history']);
        $this->assertSame('[REDACTED]', $properties['visitor']['name']);
        $this->assertSame('SIRES-ABCD1234', $properties['order_code']);
        $this->assertSame('dipertahankan', $properties['nested']['safe']);
        $this->assertSame('dipertahankan', $properties['visitor']['safe']);
    }
}

<?php

namespace Tests\Feature;

use Tests\TestCase;

class ScheduleSanityTest extends TestCase
{
    public function test_schedule_builds_without_invalid_methods(): void
    {
        // Method jadwal yang salah (mis. monthlyOnDay yang tidak ada) baru
        // meledak saat schedule di-resolve di produksi — test ini resolving
        // schedule sehingga kelas bug tertangkap sebelum deploy.
        $this->artisan('schedule:list')->assertSuccessful();
    }
}

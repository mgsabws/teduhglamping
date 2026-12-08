<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BackupDrillTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dir = sys_get_temp_dir().'/sired-steduh-drill-'.uniqid();
        mkdir($this->dir, 0777, true);

        config([
            'app.backup_directory' => $this->dir,
            'services.telegram.bot_token' => 'test-token',
            'services.telegram.chat_id' => '123456',
        ]);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir.'/*') ?: [] as $file) {
            @unlink($file);
        }
        @rmdir($this->dir);

        parent::tearDown();
    }

    public function test_valid_dump_reports_ok_to_telegram(): void
    {
        $sql = '';
        for ($i = 0; $i < 22; $i++) {
            $sql .= "CREATE TABLE `t{$i}` (`id` int);\n";
        }
        $sql .= "CREATE TABLE `reservations` (`id` int);\nCREATE TABLE `products` (`id` int);\n";

        file_put_contents($this->dir.'/db-ok.sql.gz', gzencode($sql));
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 1]], 200)]);

        $this->artisan('backups:drill')->assertSuccessful();

        Http::assertSent(fn ($request): bool => str_contains($request->url(), '/sendMessage')
            && str_contains((string) $request['text'], 'Drill restore backup — OK'));
    }

    public function test_corrupt_dump_fails_without_telegram(): void
    {
        file_put_contents($this->dir.'/db-bad.sql.gz', 'NOT-A-GZIP-FILE-AT-ALL-XXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXX');
        Http::fake();

        $this->artisan('backups:drill')->assertFailed();

        // Kegagalan → ScheduleFailureNotifier yang alert owner (bukan dobel).
        Http::assertNothingSent();
    }

    public function test_missing_backup_dir_fails(): void
    {
        config(['app.backup_directory' => $this->dir.'/tidak-ada']);
        Http::fake();

        $this->artisan('backups:drill')->assertFailed();

        Http::assertNothingSent();
    }
}

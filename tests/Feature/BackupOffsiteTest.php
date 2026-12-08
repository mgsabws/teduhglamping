<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BackupOffsiteTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dir = sys_get_temp_dir().'/sired-steduh-backups-'.uniqid();
        mkdir($this->dir, 0777, true);

        config(['app.backup_directory' => $this->dir]);
        config(['services.telegram.bot_token' => 'test-token', 'services.telegram.chat_id' => '123456']);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir.'/*') ?: [] as $file) {
            @unlink($file);
        }
        @rmdir($this->dir);

        parent::tearDown();
    }

    public function test_sends_latest_backup_to_telegram_owner(): void
    {
        file_put_contents($this->dir.'/db-lama.sql.gz', 'LAMA');
        file_put_contents($this->dir.'/db-terbaru.sql.gz', 'ISI-BACKUP-TERBARU');
        touch($this->dir.'/db-lama.sql.gz', time() - 3600);
        touch($this->dir.'/db-terbaru.sql.gz', time());

        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 1]])]);

        $this->artisan('backups:offsite')->assertSuccessful();

        // File TERBARU (mtime) yang dikirim, bukan yang terlama/alfabetis.
        // (multipart → cek lewat body mentah, bukan array access.)
        Http::assertSent(function ($request): bool {
            $body = (string) $request->body();

            return str_contains($request->url(), '/sendDocument')
                && str_contains($body, 'db-terbaru.sql.gz')
                && str_contains($body, '123456')
                && str_contains($body, 'ISI-BACKUP-TERBARU');
        });
    }

    public function test_fails_when_no_backup_file_exists(): void
    {
        Http::fake();

        $this->artisan('backups:offsite')->assertFailed();

        Http::assertNothingSent();
    }

    public function test_fails_when_telegram_not_configured(): void
    {
        file_put_contents($this->dir.'/db.sql.gz', 'X');
        config(['services.telegram.bot_token' => '']);
        Http::fake();

        $this->artisan('backups:offsite')->assertFailed();

        Http::assertNothingSent();
    }
}

<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use App\Services\ChatbotService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_visit_is_logged(): void
    {
        $this->get('/')->assertOk();

        $this->assertDatabaseHas('activity_logs', [
            'method' => 'GET',
            'path' => '/',
            'status' => 200,
            'user_id' => null,
        ]);
    }

    public function test_authenticated_admin_visit_is_logged_with_user_and_role(): void
    {
        $admin = User::create([
            'name' => 'Admin Aktivitas',
            'email' => 'adminact-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => 'admin',
        ]);
        $this->enableTwoFactor($admin); // enforcement: panel admin web butuh 2FA

        $this->actingAs($admin)->get('/admin')->assertOk();

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'user_role' => 'admin',
            'path' => 'admin',
            'status' => 200,
        ]);
    }

    public function test_chatbot_personal_content_is_not_written_to_activity_log(): void
    {
        $chatbot = $this->mock(ChatbotService::class);
        $chatbot->shouldReceive('ask')->once()->andReturn('Jawaban');

        $this->postJson('/api/chat', [
            'message' => 'Nomor saya 08123456789',
            'history' => [['role' => 'user', 'text' => 'Email saya pribadi@example.com']],
            'user_name' => 'Budi Santoso',
            'session_id' => 'sesi-pribadi-123',
        ])->assertOk();

        $log = ActivityLog::query()->where('route', 'api.chatbot.ask')->firstOrFail();
        $input = $log->properties['input'];

        $this->assertSame('[REDACTED]', $input['message']);
        $this->assertSame('[REDACTED]', $input['history']);
        $this->assertSame('[REDACTED]', $input['user_name']);
        $this->assertSame('[REDACTED]', $input['session_id']);
        $this->assertStringNotContainsString('08123456789', (string) json_encode($log->properties));
        $this->assertStringNotContainsString('pribadi@example.com', (string) json_encode($log->properties));
        $this->assertStringNotContainsString('Budi Santoso', (string) json_encode($log->properties));
    }

    public function test_polling_and_static_assets_are_not_logged(): void
    {
        $admin = User::create([
            'name' => 'Admin Poll',
            'email' => 'adminpoll-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => 'admin',
        ]);

        $before = ActivityLog::count();

        $this->actingAs($admin)->getJson('/api/admin/notifications')->assertOk();
        $this->get('/favicon.ico');

        $this->assertSame($before, ActivityLog::count());
    }

    public function test_admin_can_filter_activity_for_konten_role(): void
    {
        ActivityLog::create([
            'ip' => '127.0.0.1',
            'method' => 'GET',
            'path' => '/cms',
            'status' => 200,
            'user_role' => User::ROLE_KONTEN,
            'event' => 'http.request',
        ]);
        ActivityLog::create([
            'ip' => '127.0.0.1',
            'method' => 'GET',
            'path' => '/pos',
            'status' => 200,
            'user_role' => User::ROLE_KASIR,
            'event' => 'http.request',
        ]);

        $admin = User::create([
            'name' => 'Admin Konten Log',
            'email' => 'admin-konten-log-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_ADMIN,
        ]);
        $this->enableTwoFactor($admin);

        $response = $this->actingAs($admin)
            ->getJson('/api/admin/activity?role=konten')
            ->assertOk();

        $response->assertJsonPath('meta.total', 1);
        $response->assertJsonPath('data.0.user_role', User::ROLE_KONTEN);
        $response->assertJsonPath('data.0.path', '/cms');
    }

    public function test_admin_activity_view_exposes_konten_filter(): void
    {
        $admin = User::create([
            'name' => 'Admin Konten View',
            'email' => 'admin-konten-view-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => User::ROLE_ADMIN,
        ]);
        $this->enableTwoFactor($admin);

        $this->actingAs($admin)
            ->get('/admin/activity')
            ->assertOk()
            ->assertSee('value="konten"', false)
            ->assertSee('konten: \'KONTEN\'', false);
    }

    public function test_admin_can_clear_activity_log(): void
    {
        ActivityLog::create([
            'ip' => '127.0.0.1',
            'method' => 'GET',
            'path' => '/',
            'status' => 200,
        ]);

        $admin = User::create([
            'name' => 'Admin Clear',
            'email' => 'adminclear-'.uniqid().'@simateduh.test',
            'password' => bcrypt('secret'),
            'role' => 'admin',
        ]);

        $this->actingAs($admin)
            ->postJson('/api/admin/activity/clear')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseCount('activity_logs', 1); // baris log request itu sendiri boleh tersimpan, sisanya terhapus
    }
}

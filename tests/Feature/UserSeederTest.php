<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_seeder_skips_non_local_environments(): void
    {
        $this->app['env'] = 'production';

        (new UserSeeder)->run();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_rerunning_local_user_seeder_does_not_reset_existing_passwords(): void
    {
        $this->app['env'] = 'local';

        (new UserSeeder)->run();

        $admin = User::where('email', 'admin@simateduh.com')->firstOrFail();
        $admin->update(['password' => 'a-strong-custom-password']);

        (new UserSeeder)->run();

        $this->assertSame(4, User::query()->count());
        $this->assertTrue(password_verify('a-strong-custom-password', $admin->fresh()->password));
    }
}

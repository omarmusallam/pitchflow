<?php

namespace Tests\Feature;

use App\Models\PlatformSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlatformSettingsAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_regular_users_cannot_see_or_change_platform_settings(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/platform-settings')->assertForbidden();
        $this->actingAs($user)->patch('/platform-settings', ['app_name' => 'Hacked'])->assertForbidden();
        $this->actingAs($user)->get('/dashboard')->assertOk()->assertDontSee(route('platform-settings.edit'));

        $this->assertSame('PitchFlow', PlatformSetting::current()->app_name);
    }

    public function test_admins_can_change_platform_settings(): void
    {
        $admin = User::factory()->create();
        $this->artisan('platform:admin', ['email' => $admin->email])->assertSuccessful();

        $this->actingAs($admin->fresh())->get('/dashboard')->assertSee(route('platform-settings.edit'));
        $this->actingAs($admin->fresh())->patch('/platform-settings', ['app_name' => 'New name'])->assertRedirect();

        $this->assertSame('New name', PlatformSetting::current()->app_name);
    }

    public function test_admin_access_can_be_revoked(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['is_admin' => true])->save();

        $this->artisan('platform:admin', ['email' => $user->email, '--revoke' => true])->assertSuccessful();

        $this->assertFalse($user->fresh()->is_admin);
    }

    public function test_admin_command_reports_an_unknown_email(): void
    {
        $this->artisan('platform:admin', ['email' => 'nobody@example.com'])->assertFailed();
    }

    public function test_nobody_can_make_themselves_admin_through_forms(): void
    {
        $this->post('/register', [
            'name' => 'Eve', 'email' => 'eve@example.com',
            'password' => 'password', 'password_confirmation' => 'password', 'is_admin' => 1,
        ]);
        $user = User::where('email', 'eve@example.com')->firstOrFail();
        $this->patch('/profile', ['name' => 'Eve', 'email' => 'eve@example.com', 'is_admin' => 1]);

        $this->assertFalse($user->fresh()->is_admin);
    }
}

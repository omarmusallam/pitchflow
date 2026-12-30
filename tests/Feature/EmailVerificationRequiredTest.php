<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class EmailVerificationRequiredTest extends TestCase
{
    use RefreshDatabase;

    public function test_unverified_users_are_sent_to_the_verification_page(): void
    {
        $user = User::factory()->unverified()->create();

        foreach (['/dashboard', '/proposals', '/clients'] as $page) {
            $this->actingAs($user)->get($page)->assertRedirect(route('verification.notice'));
        }
    }

    public function test_new_users_receive_a_verification_email(): void
    {
        Notification::fake();

        $this->post('/register', [
            'name' => 'Omar', 'email' => 'omar@example.com',
            'password' => 'password', 'password_confirmation' => 'password',
        ]);

        Notification::assertSentTo(User::where('email', 'omar@example.com')->firstOrFail(), VerifyEmail::class);
    }
}

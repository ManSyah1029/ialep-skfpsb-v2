<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_links_to_the_reset_form(): void
    {
        $this->get(route('login'))->assertOk()->assertSee(route('password.request'), false);
        $this->get(route('password.request'))->assertOk()->assertSee('Email me a reset link');
    }

    public function test_reply_is_the_same_for_active_unknown_and_deactivated_accounts(): void
    {
        Notification::fake();
        $active = User::factory()->create(['is_active' => true]);
        $deactivated = User::factory()->create(['is_active' => false]);

        foreach ([$active->email, $deactivated->email, 'nobody@ialep.test'] as $email) {
            $this->from(route('password.request'))
                ->post(route('password.email'), ['email' => $email])
                ->assertRedirect(route('password.request'))
                ->assertSessionHasNoErrors()
                ->assertSessionHas('status', fn (string $status) => str_starts_with($status, "If {$email} has an account"));
        }

        Notification::assertSentTo($active, ResetPassword::class);
        Notification::assertNotSentTo($deactivated, ResetPassword::class);
        Notification::assertCount(1);
    }

    public function test_customer_can_set_a_new_password_from_the_emailed_link(): void
    {
        config(['session.driver' => 'database']);
        $user = User::factory()->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true, 'password' => 'old-password']);
        $token = Password::createToken($user);
        DB::table('sessions')->insert([
            'id' => 'other-device', 'user_id' => $user->id, 'payload' => '', 'last_activity' => now()->timestamp,
        ]);

        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->assertOk()
            ->assertSee($user->email)
            ->assertSee('At least 8 characters.');

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'new-password-1',
            'password_confirmation' => 'new-password-1',
        ])->assertRedirect(route('login'))->assertSessionHas('status');

        $this->assertTrue(Hash::check('new-password-1', $user->fresh()->password));
        $this->assertDatabaseMissing('sessions', ['id' => 'other-device']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.password_reset', 'user_id' => $user->id]);

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'new-password-1']);
        $this->assertAuthenticatedAs($user);
    }

    public function test_used_wrong_or_deactivated_links_are_refused_with_the_same_message(): void
    {
        $user = User::factory()->create(['is_active' => true, 'password' => 'old-password']);
        $deactivated = User::factory()->create(['is_active' => false, 'password' => 'old-password']);
        $new = ['password' => 'new-password-1', 'password_confirmation' => 'new-password-1'];
        $message = 'This reset link has expired or does not match this email. Request a new link.';

        $attempts = [
            ['token' => 'wrong-token', 'email' => $user->email],
            ['token' => Password::createToken($user), 'email' => 'nobody@ialep.test'],
            ['token' => Password::createToken($deactivated), 'email' => $deactivated->email],
        ];

        foreach ($attempts as $attempt) {
            $this->post(route('password.update'), [...$attempt, ...$new])->assertSessionHasErrors(['email' => $message]);
        }

        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
        $this->assertTrue(Hash::check('old-password', $deactivated->fresh()->password));

        $token = Password::createToken($user);
        $this->post(route('password.update'), ['token' => $token, 'email' => $user->email, ...$new])->assertRedirect(route('login'));
        $this->post(route('password.update'), ['token' => $token, 'email' => $user->email, ...$new])->assertSessionHasErrors(['email' => $message]);
    }

    public function test_reset_requests_are_rate_limited(): void
    {
        Notification::fake();

        for ($i = 1; $i <= 5; $i++) {
            $this->post(route('password.email'), ['email' => "person{$i}@ialep.test"])->assertSessionHasNoErrors();
        }

        $this->post(route('password.email'), ['email' => 'person6@ialep.test'])->assertSessionHasErrors('email');
    }
}

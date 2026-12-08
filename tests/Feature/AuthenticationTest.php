<?php

namespace Tests\Feature;

use App\Models\LoginHistory;
use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    public function test_login_page_shows_branding(): void
    {
        $this->get('/login')->assertOk()->assertSee('CampusSetuERP')->assertSee('SAISCOM');
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/students')->assertRedirect('/login');
    }

    public function test_user_can_login_with_email_and_is_logged_in_history(): void
    {
        $this->post('/login', ['login' => 'collegeadmin@campussetu.local', 'password' => 'Demo@123'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
        $user = User::where('email', 'collegeadmin@campussetu.local')->first();
        $this->assertNotNull($user->fresh()->last_login_at);
        $this->assertTrue(LoginHistory::where('user_id', $user->id)->where('status', 'success')->exists());
    }

    public function test_user_can_login_with_username(): void
    {
        $this->post('/login', ['login' => 'admin', 'password' => 'Admin@123'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
    }

    public function test_wrong_password_is_rejected_and_recorded(): void
    {
        $this->from('/login')->post('/login', ['login' => 'accountant@campussetu.local', 'password' => 'wrong-password'])
            ->assertRedirect('/login')->assertSessionHasErrors('login');
        $this->assertGuest();
        $this->assertTrue(LoginHistory::where('login', 'accountant@campussetu.local')->where('status', 'failed')->exists());
    }

    public function test_login_is_locked_after_five_failed_attempts(): void
    {
        RateLimiter::clear('librarian@campussetu.local|127.0.0.1');
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['login' => 'librarian@campussetu.local', 'password' => 'bad']);
        }
        $this->post('/login', ['login' => 'librarian@campussetu.local', 'password' => 'Demo@123'])->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_inactive_user_cannot_login(): void
    {
        User::where('email', 'hr@campussetu.local')->update(['is_active' => false]);
        $this->post('/login', ['login' => 'hr@campussetu.local', 'password' => 'Demo@123'])->assertSessionHasErrors();
        $this->assertGuest();
    }

    public function test_logged_in_user_is_blocked_after_being_deactivated(): void
    {
        $user = $this->loginAs('hod');
        $user->update(['is_active' => false]);
        $this->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_user_can_logout(): void
    {
        $this->loginAs('faculty');
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_must_change_password_forces_password_change(): void
    {
        $user = $this->loginAs('exam');
        $user->update(['must_change_password' => true]);
        $this->get('/dashboard')->assertRedirect(route('password.change'));
        $this->post(route('password.change.update'), ['current_password' => 'Demo@123', 'password' => 'NewPass@2026', 'password_confirmation' => 'NewPass@2026'])
            ->assertRedirect();
        $this->assertFalse($user->fresh()->must_change_password);
        $this->get('/dashboard')->assertOk();
    }

    public function test_passwords_are_stored_hashed(): void
    {
        $user = User::where('email', 'admin@campussetu.local')->first();
        $this->assertNotSame('Admin@123', $user->getRawOriginal('password'));
        $this->assertStringStartsWith('$2y$', $user->getRawOriginal('password'));
    }

    public function test_security_headers_are_sent(): void
    {
        $this->get('/login')->assertHeader('X-Frame-Options')->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_console_password_reset_rejects_weak_password_and_reactivates_account(): void
    {
        $admin = User::where('username', 'admin')->first();
        $admin->update(['is_active' => false]);

        // weak password three times: nothing changes
        $this->artisan('campussetu:reset-password', ['login' => 'admin'])
            ->expectsQuestion('New password (min 8 characters, letters and numbers)', 'short')
            ->expectsQuestion('Type the same password again', 'short')
            ->expectsQuestion('New password (min 8 characters, letters and numbers)', 'abcdefgh')
            ->expectsQuestion('Type the same password again', 'abcdefgh')
            ->expectsQuestion('New password (min 8 characters, letters and numbers)', 'Valid1234')
            ->expectsQuestion('Type the same password again', 'Different99')
            ->assertExitCode(1);
        $this->post('/login', ['login' => 'admin', 'password' => 'Valid1234'])->assertSessionHasErrors('login');

        $this->artisan('campussetu:reset-password', ['login' => 'admin'])
            ->expectsQuestion('New password (min 8 characters, letters and numbers)', 'NewPass2026')
            ->expectsQuestion('Type the same password again', 'NewPass2026')
            ->assertExitCode(0);
        $this->assertTrue($admin->fresh()->is_active);
        $this->post('/login', ['login' => 'admin', 'password' => 'NewPass2026'])->assertRedirect();
        $this->assertAuthenticatedAs($admin->fresh());

        $this->artisan('campussetu:reset-password', ['login' => 'nobody@nowhere.test'])->assertExitCode(1);
    }
}

<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\LoginHistory;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'login' => ['required', 'string', 'max:191'],
            'password' => ['required', 'string', 'max:191'],
        ]);
        $key = Str::lower($data['login']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->history(null, $data['login'], 'locked', $request);
            throw ValidationException::withMessages(['login' => 'Too many login attempts. Try again in '.RateLimiter::availableIn($key).' seconds.']);
        }
        $field = filter_var($data['login'], FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
        $user = User::where($field, $data['login'])->first();

        if (! $user || ! Auth::attempt([$field => $data['login'], 'password' => $data['password']], $request->boolean('remember'))) {
            RateLimiter::hit($key, 60);
            $this->history($user, $data['login'], 'failed', $request);
            throw ValidationException::withMessages(['login' => 'Invalid login details.']);
        }
        if (! $user->is_active) {
            Auth::logout();
            $this->history($user, $data['login'], 'failed', $request);
            throw ValidationException::withMessages(['login' => 'Your account is deactivated. Contact the administrator.']);
        }
        RateLimiter::clear($key);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now(), 'last_login_ip' => $request->ip()])->save();
        $this->history($user, $data['login'], 'success', $request);
        ActivityLogger::log('auth', 'login', "{$user->name} logged in", $user, [], $user->college_id);

        if (! $user->hasPermission('dashboard.view') && $user->hasPermission('portal.student')) {
            return redirect()->intended(route('portal.profile'));
        }

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request)
    {
        $user = $request->user();
        if ($user) {
            $this->history($user, $user->email, 'logout', $request);
        }
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'You have been logged out.');
    }

    protected function history(?User $user, string $login, string $status, Request $request): void
    {
        LoginHistory::create([
            'user_id' => $user?->id,
            'login' => mb_substr($login, 0, 191),
            'status' => $status,
            'ip_address' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
        ]);
    }
}

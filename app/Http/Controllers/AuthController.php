<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\LoginEvent;
use App\Models\User;
use App\Support\Totp;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Support\Timebox;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class AuthController extends Controller
{
    private const LIMITS = ['pair' => [5, 300], 'account' => [10, 900], 'ip' => [30, 900]];

    private const DUMMY_HASH = '$2y$12$a5/mIMvS99eTJaB6wDBuO.cCs6wcyX7bVH4lgPL73QCrUI2F1TrEe';

    public function loginForm()
    {
        return Inertia::render('Auth/Login');
    }

    public function registerForm()
    {
        return Inertia::render('Auth/Register');
    }

    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|email|max:150', 'password' => 'required|string|max:255']);
        $email = Str::lower(trim($data['email']));
        $keys = $this->throttleKeys($email, $request->ip());
        $this->ensureNotLocked($keys, $email);

        $user = app(Timebox::class)->call(function () use ($email, $data) {
            $user = User::where('email', $email)->first();
            $valid = Hash::check($data['password'], $user?->password ?? self::DUMMY_HASH);

            return $valid && $user ? $user : null;
        }, 500_000);

        if (! $user) {
            $this->failed($keys, $email);
        }
        RateLimiter::clear($keys['pair']);
        RateLimiter::clear($keys['account']);

        if ($user->hasTwoFactor()) {
            $request->session()->regenerate();
            $request->session()->put('login', ['id' => $user->id, 'remember' => $request->boolean('remember'), 'expires' => now()->addMinutes(5)->timestamp]);

            return redirect()->route('two-factor.login');
        }

        return $this->complete($request, $user, $request->boolean('remember'));
    }

    public function twoFactorForm(Request $request)
    {
        return $this->pendingUser($request) ? Inertia::render('Auth/TwoFactorChallenge') : redirect()->route('login');
    }

    public function twoFactorLogin(Request $request)
    {
        $user = $this->pendingUser($request);
        if (! $user) {
            return redirect()->route('login')->withErrors(['email' => 'Your sign-in session expired. Please log in again.']);
        }
        $data = $request->validate(['code' => 'nullable|string|max:20', 'recovery_code' => 'nullable|string|max:30']);
        $key = '2fa:'.$user->id;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            LoginEvent::record('2fa_locked', $user);
            throw ValidationException::withMessages(['code' => 'Too many attempts. Try again in '.RateLimiter::availableIn($key).' seconds.']);
        }

        $recovery = ! empty($data['recovery_code']);
        $ok = $recovery
            ? $user->useRecoveryCode($data['recovery_code'])
            : Totp::verify($user->two_factor_secret, (string) ($data['code'] ?? ''), (string) $user->id);

        if (! $ok) {
            RateLimiter::hit($key, 300);
            LoginEvent::record('2fa_failed', $user);
            throw ValidationException::withMessages([$recovery ? 'recovery_code' : 'code' => 'The code is invalid.']);
        }
        RateLimiter::clear($key);
        $remember = $request->session()->pull('login')['remember'] ?? false;
        $recovery && LoginEvent::record('recovery_code_used', $user);

        return $this->complete($request, $user, $remember);
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email:rfc|max:150|unique:users',
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
        ]);
        $user = User::create(['email' => Str::lower(trim($data['email']))] + $data);
        event(new Registered($user));
        LoginEvent::record('registered', $user);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('verification.notice');
    }

    public function verifyNotice(Request $request)
    {
        return $request->user()->hasVerifiedEmail()
            ? redirect()->route('dashboard')
            : Inertia::render('Auth/VerifyEmail', ['status' => session('status')]);
    }

    public function verify(EmailVerificationRequest $request)
    {
        $request->fulfill();

        return redirect()->route('dashboard')->with('success', 'Email verified. Welcome aboard!');
    }

    public function resendVerification(Request $request)
    {
        if (! $request->user()->hasVerifiedEmail()) {
            $request->user()->sendEmailVerificationNotification();
        }

        return back()->with('status', 'A new verification link has been sent to your email address.');
    }

    public function forgotForm()
    {
        return Inertia::render('Auth/ForgotPassword', ['status' => session('status')]);
    }

    public function sendResetLink(Request $request)
    {
        $request->validate(['email' => 'required|email|max:150']);
        app(Timebox::class)->call(fn () => Password::sendResetLink(['email' => Str::lower(trim($request->email))]), 600_000);

        return back()->with('status', 'If that email has an account, we sent a password reset link to it.');
    }

    public function resetForm(Request $request, string $token)
    {
        return Inertia::render('Auth/ResetPassword', ['token' => $token, 'email' => (string) $request->query('email')]);
    }

    public function resetPassword(Request $request)
    {
        $data = $request->validate(['token' => 'required|string', 'email' => 'required|email|max:150', 'password' => ['required', 'confirmed', PasswordRule::defaults()]]);
        $data['email'] = Str::lower(trim($data['email']));
        $status = Password::reset($data, function (User $user, string $password) {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60), 'email_verified_at' => $user->email_verified_at ?? now()])->save();
            DB::table('sessions')->where('user_id', $user->id)->delete();
            event(new PasswordReset($user));
            LoginEvent::record('password_reset', $user);
        });
        if ($status !== Password::PASSWORD_RESET) {
            return back()->withErrors(['email' => __($status)]);
        }
        $keys = $this->throttleKeys($data['email'], $request->ip());
        RateLimiter::clear($keys['pair']);
        RateLimiter::clear($keys['account']);

        return redirect()->route('login')->with('success', 'Password reset. You can log in now.');
    }

    public function logout(Request $request)
    {
        LoginEvent::record('logout', $request->user());
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function complete(Request $request, User $user, bool $remember)
    {
        Auth::login($user, $remember);
        $request->session()->regenerate();
        $request->session()->forget('login');
        LoginEvent::record('login', $user);

        return redirect()->intended(route('dashboard'));
    }

    private function pendingUser(Request $request): ?User
    {
        $login = $request->session()->get('login');
        if (! $login || $login['expires'] < now()->timestamp) {
            $request->session()->forget('login');

            return null;
        }

        return User::find($login['id']);
    }

    private function throttleKeys(string $email, string $ip): array
    {
        return ['pair' => 'login:'.sha1("$email|$ip"), 'account' => 'login-account:'.sha1($email), 'ip' => 'login-ip:'.$ip];
    }

    private function ensureNotLocked(array $keys, string $email): void
    {
        foreach ($keys as $name => $key) {
            if (RateLimiter::tooManyAttempts($key, self::LIMITS[$name][0])) {
                LoginEvent::record('lockout', null, $email);
                $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);
                throw ValidationException::withMessages(['email' => "Too many failed sign-in attempts. Try again in $minutes minute(s) or reset your password."]);
            }
        }
    }

    private function failed(array $keys, string $email): never
    {
        foreach ($keys as $name => $key) {
            RateLimiter::hit($key, self::LIMITS[$name][1]);
        }
        $user = User::where('email', $email)->first();
        LoginEvent::record('failed', $user, $email);
        if ($user && RateLimiter::attempts($keys['account']) === self::LIMITS['account'][0]) {
            AppNotification::send([$user->id], 'Your account was temporarily locked after repeated failed sign-in attempts. If this was not you, change your password.', route('profile', [], false));
        }

        throw ValidationException::withMessages(['email' => 'These credentials do not match our records.']);
    }
}

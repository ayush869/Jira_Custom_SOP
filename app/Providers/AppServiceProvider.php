<?php

namespace App\Providers;

use App\Models\LoginEvent;
use App\Models\TeamInvitation;
use Illuminate\Auth\Events\Verified;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        Password::defaults(fn () => Password::min(8)->max(128)->letters()->mixedCase()->numbers()
            ->when($this->app->isProduction(), fn ($rule) => $rule->uncompromised()));

        $base = fn (string $path) => rtrim((string) config('app.url'), '/').$path;
        ResetPassword::createUrlUsing(fn ($user, string $token) => $base(route('password.reset', ['token' => $token, 'email' => $user->getEmailForPasswordReset()], false)));
        VerifyEmail::createUrlUsing(fn ($user) => $base(URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'id' => $user->getKey(), 'hash' => sha1($user->getEmailForVerification()),
        ], false)));

        Event::listen(Verified::class, function (Verified $event) {
            TeamInvitation::where('email', $event->user->email)->whereNull('user_id')->where('status', 'pending')->update(['user_id' => $event->user->id]);
            LoginEvent::record('email_verified', $event->user);
        });

        $by = fn (Request $request) => $request->user()?->id ?: $request->ip();
        RateLimiter::for('app', fn (Request $r) => Limit::perMinute(300)->by('app:'.$by($r)));
        RateLimiter::for('writes', fn (Request $r) => $r->isMethodSafe() ? Limit::none() : Limit::perMinute(60)->by('writes:'.$by($r)));
        RateLimiter::for('uploads', fn (Request $r) => [Limit::perMinute(10)->by('up:'.$by($r)), Limit::perDay(200)->by('upd:'.$by($r))]);
        RateLimiter::for('invites', fn (Request $r) => [Limit::perMinute(10)->by('inv:'.$by($r)), Limit::perDay(100)->by('invd:'.$by($r))]);
        $ip = fn (string $name, int $max) => RateLimiter::for($name, fn (Request $r) => Limit::perMinute($max)->by("$name:".$r->ip()));
        $ip('login', 10);
        $ip('register', 5);
        $ip('password-email', 3);
        $ip('password-reset', 6);
        $ip('two-factor', 10);
        RateLimiter::for('verify', fn (Request $r) => Limit::perMinute(6)->by('verify:'.$by($r)));
        RateLimiter::for('verify-send', fn (Request $r) => Limit::perMinute(3)->by('verify-send:'.$by($r)));
        RateLimiter::for('sensitive', fn (Request $r) => Limit::perMinute(5)->by('sens:'.$by($r)));
    }
}

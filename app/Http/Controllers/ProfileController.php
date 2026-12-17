<?php

namespace App\Http\Controllers;

use App\Models\LoginEvent;
use App\Models\User;
use App\Support\Totp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;

class ProfileController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();
        $pending = $user->two_factor_secret && ! $user->hasTwoFactor();

        return Inertia::render('Profile', [
            'twoFactor' => [
                'enabled' => $user->hasTwoFactor(),
                'pending' => $pending,
                'secret' => $pending ? $user->two_factor_secret : null,
                'uri' => $pending ? Totp::uri($user->two_factor_secret, $user->email, config('app.name')) : null,
                'remaining' => $user->hasTwoFactor() ? count($user->two_factor_recovery_codes ?? []) : 0,
            ],
            'recoveryCodes' => session('recovery'),
            'sessions' => DB::table('sessions')->where('user_id', $user->id)->orderByDesc('last_activity')->limit(10)->get(['id', 'ip_address', 'user_agent', 'last_activity'])
                ->map(fn ($s) => ['current' => $s->id === $request->session()->getId(), 'ip' => $s->ip_address, 'agent' => Str::limit((string) $s->user_agent, 120), 'last_active' => date(DATE_ATOM, $s->last_activity)]),
            'events' => $user->loginEvents()->latest('id')->paginate(8, ['id', 'event', 'ip', 'user_agent', 'created_at'], 'events_page')->withQueryString(),
        ]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $request->merge(['email' => Str::lower(trim((string) $request->email))]);
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email:rfc|max:150|unique:users,email,'.$user->id,
            'password' => ['nullable', 'confirmed', Password::defaults()],
            'current_password' => [($request->filled('password') || $request->email !== $user->email) ? 'required' : 'nullable', 'current_password'],
        ]);
        $emailChanged = $data['email'] !== $user->email;
        $user->fill(array_filter(['name' => $data['name'], 'email' => $data['email'], 'password' => $data['password'] ?? null]));
        if ($emailChanged) {
            $user->email_verified_at = null;
        }
        $user->save();

        if ($request->filled('password')) {
            $user->forceFill(['remember_token' => Str::random(60)])->save();
            $this->dropOtherSessions($request, $user);
            LoginEvent::record('password_changed', $user);
        }
        if ($emailChanged) {
            LoginEvent::record('email_changed', $user);
            $user->sendEmailVerificationNotification();

            return redirect()->route('verification.notice')->with('status', 'Email changed. Please verify your new address.');
        }

        return back()->with('success', 'Profile updated.');
    }

    public function enableTwoFactor(Request $request)
    {
        $request->validate(['password' => 'required|current_password']);
        $request->user()->forceFill(['two_factor_secret' => Totp::secret(), 'two_factor_confirmed_at' => null, 'two_factor_recovery_codes' => null])->save();

        return back();
    }

    public function confirmTwoFactor(Request $request)
    {
        $user = $request->user();
        $code = $request->validate(['code' => 'required|string|max:20'])['code'];
        abort_unless($user->two_factor_secret && ! $user->hasTwoFactor(), 422, 'Start two-step verification setup first.');
        if (! Totp::verify($user->two_factor_secret, $code, (string) $user->id)) {
            return back()->withErrors(['code' => 'The code is invalid. Check your authenticator app and try again.']);
        }
        $codes = User::recoveryCodes();
        $user->forceFill(['two_factor_confirmed_at' => now(), 'two_factor_recovery_codes' => $codes])->save();
        LoginEvent::record('2fa_enabled', $user);

        return back()->with('success', 'Two-step verification is on.')->with('recovery', $codes);
    }

    public function recoveryCodes(Request $request)
    {
        $request->validate(['password' => 'required|current_password']);
        $user = $request->user();
        abort_unless($user->hasTwoFactor(), 422, 'Two-step verification is not enabled.');
        $codes = User::recoveryCodes();
        $user->forceFill(['two_factor_recovery_codes' => $codes])->save();

        return back()->with('success', 'New recovery codes generated. Old codes no longer work.')->with('recovery', $codes);
    }

    public function disableTwoFactor(Request $request)
    {
        $request->validate(['password' => 'required|current_password']);
        $user = $request->user();
        $user->forceFill(['two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null])->save();
        LoginEvent::record('2fa_disabled', $user);

        return back()->with('success', 'Two-step verification is off.');
    }

    public function logoutOtherSessions(Request $request)
    {
        $request->validate(['password' => 'required|current_password']);
        $user = $request->user();
        $user->forceFill(['remember_token' => Str::random(60)])->save();
        $this->dropOtherSessions($request, $user);
        LoginEvent::record('sessions_revoked', $user);

        return back()->with('success', 'Logged out of all other sessions.');
    }

    private function dropOtherSessions(Request $request, User $user): void
    {
        DB::table('sessions')->where('user_id', $user->id)->where('id', '!=', $request->session()->getId())->delete();
    }
}

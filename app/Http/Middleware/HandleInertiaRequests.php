<?php

namespace App\Http\Middleware;

use App\Models\AppNotification;
use App\Models\Issue;
use App\Models\Project;
use App\Models\TeamInvitation;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'appName' => config('app.name'),
            'auth' => ['user' => $user ? $user->only('id', 'name', 'email') + ['verified' => $user->hasVerifiedEmail()] : null],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'open' => fn () => $request->session()->get('open'),
            ],
            'enums' => ['types' => Issue::TYPES, 'priorities' => Issue::PRIORITIES],
            'nav' => fn () => $user ? [
                'projects' => Project::whereIn('id', $user->projectIds())->orderBy('name')->get(['id', 'name', 'key']),
                'unread' => AppNotification::where('user_id', $user->id)->whereNull('read_at')->count(),
                'invites' => TeamInvitation::where(['type' => 'invite', 'status' => 'pending'])
                    ->where(fn ($q) => $q->where('user_id', $user->id)->when($user->hasVerifiedEmail(), fn ($q) => $q->orWhere('email', $user->email)))->count(),
            ] : null,
        ];
    }
}

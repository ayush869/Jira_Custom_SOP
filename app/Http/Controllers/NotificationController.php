<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use Illuminate\Http\Request;
use Inertia\Inertia;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        return Inertia::render('Notifications', [
            'notifications' => AppNotification::where('user_id', $request->user()->id)->latest()->paginate(30),
        ]);
    }

    public function feed(Request $request)
    {
        return AppNotification::where('user_id', $request->user()->id)->latest()->limit(8)->get();
    }

    public function open(AppNotification $notification)
    {
        abort_unless($notification->user_id === auth()->id(), 403);
        $notification->update(['read_at' => $notification->read_at ?? now()]);

        $url = (string) $notification->url;

        return redirect(str_starts_with($url, '/') && ! str_starts_with($url, '//') && ! str_contains($url, '\\') ? $url : route('notifications.index'));
    }

    public function readAll(Request $request)
    {
        AppNotification::where('user_id', $request->user()->id)->whereNull('read_at')->update(['read_at' => now()]);

        return back();
    }
}

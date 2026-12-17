<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class LoginEvent extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'email', 'event', 'ip', 'user_agent'];

    public static function record(string $event, ?User $user = null, ?string $email = null): void
    {
        $request = request();
        $data = [
            'user_id' => $user?->id,
            'email' => Str::limit($email ?? $user?->email, 150, ''),
            'event' => $event,
            'ip' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
        ];
        self::create($data);
        Log::channel('security')->info($event, $data);
    }
}

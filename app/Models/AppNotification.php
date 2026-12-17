<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppNotification extends Model
{
    protected $fillable = ['user_id', 'title', 'url', 'read_at'];

    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }

    public static function send(iterable $userIds, string $title, ?string $url = null): void
    {
        collect($userIds)->filter()->unique()->reject(fn ($id) => $id == auth()->id())
            ->each(fn ($id) => self::create(['user_id' => $id, 'title' => $title, 'url' => $url]));
    }
}

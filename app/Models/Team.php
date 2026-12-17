<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Team extends Model
{
    protected $fillable = ['name', 'description', 'owner_id', 'join_code'];

    protected static function booted(): void
    {
        static::creating(fn (Team $team) => $team->join_code ??= self::newCode());
    }

    public static function newCode(): string
    {
        return strtoupper(Str::random(8));
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function members()
    {
        return $this->belongsToMany(User::class)->withPivot('role')->withTimestamps();
    }

    public function projects()
    {
        return $this->hasMany(Project::class);
    }

    public function invitations()
    {
        return $this->hasMany(TeamInvitation::class);
    }

    public function roleOf(?User $user): ?string
    {
        return $user ? DB::table('team_user')->where('team_id', $this->id)->where('user_id', $user->id)->value('role') : null;
    }

    public function isAdmin(User $user): bool
    {
        return in_array($this->roleOf($user), ['owner', 'admin']);
    }

    public function adminIds()
    {
        return DB::table('team_user')->where('team_id', $this->id)->whereIn('role', ['owner', 'admin'])->pluck('user_id');
    }
}

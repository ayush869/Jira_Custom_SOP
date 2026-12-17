<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed'];
    }

    public function teams()
    {
        return $this->belongsToMany(Team::class)->withPivot('role')->withTimestamps();
    }

    public function savedFilters()
    {
        return $this->hasMany(SavedFilter::class);
    }

    public function projectIds(): Collection
    {
        return Project::whereIn('team_id', $this->teams()->pluck('teams.id'))->pluck('id');
    }

    public function teammates()
    {
        return User::whereHas('teams', fn ($q) => $q->whereIn('teams.id', $this->teams()->pluck('teams.id')))
            ->orderBy('name')->get(['id', 'name', 'email']);
    }
}

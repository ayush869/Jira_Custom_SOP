<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    protected $fillable = ['team_id', 'name', 'key', 'description', 'lead_id'];

    protected static function booted(): void
    {
        static::created(function (Project $project) {
            foreach ([['To Do', 'todo'], ['In Progress', 'in_progress'], ['In Review', 'in_progress'], ['Done', 'done']] as $i => [$name, $category]) {
                $project->statuses()->create(compact('name', 'category') + ['position' => $i]);
            }
        });
    }

    public function team()
    {
        return $this->belongsTo(Team::class);
    }

    public function lead()
    {
        return $this->belongsTo(User::class, 'lead_id');
    }

    public function statuses()
    {
        return $this->hasMany(Status::class)->orderBy('position');
    }

    public function sprints()
    {
        return $this->hasMany(Sprint::class);
    }

    public function issues()
    {
        return $this->hasMany(Issue::class);
    }

    public function members()
    {
        return $this->team->members()->orderBy('name')->get(['users.id', 'users.name', 'users.email'])
            ->map(fn ($u) => ['id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'role' => $u->pivot->role]);
    }

    public function mentioned(?string $text): array
    {
        if (! str_contains((string) $text, '@')) {
            return [];
        }

        return $this->members()->filter(fn ($m) => stripos($text, '@'.$m['name']) !== false)->pluck('id')->all();
    }
}

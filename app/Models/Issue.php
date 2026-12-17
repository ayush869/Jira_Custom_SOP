<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Issue extends Model
{
    public const TYPES = ['epic', 'story', 'task', 'bug', 'subtask'];

    public const PRIORITIES = ['lowest', 'low', 'medium', 'high', 'highest'];

    private const TRACKED = [
        'title' => 'Title', 'description' => 'Description', 'status_id' => 'Status', 'assignee_id' => 'Assignee',
        'priority' => 'Priority', 'type' => 'Type', 'sprint_id' => 'Sprint', 'story_points' => 'Story points',
        'due_date' => 'Due date', 'parent_id' => 'Parent', 'labels' => 'Labels',
    ];

    protected $fillable = [
        'project_id', 'number', 'key', 'type', 'title', 'description', 'status_id', 'priority', 'assignee_id',
        'reporter_id', 'parent_id', 'sprint_id', 'story_points', 'due_date', 'labels', 'position',
    ];

    protected function casts(): array
    {
        return ['labels' => 'array', 'due_date' => 'date:Y-m-d'];
    }

    protected static function booted(): void
    {
        static::created(fn (Issue $issue) => $issue->activities()->create(['user_id' => auth()->id(), 'action' => 'created']));

        static::updated(function (Issue $issue) {
            foreach (self::TRACKED as $field => $label) {
                if (! $issue->wasChanged($field)) {
                    continue;
                }
                $issue->activities()->create([
                    'user_id' => auth()->id(),
                    'action' => 'updated',
                    'field' => $label,
                    'old_value' => self::display($field, $issue->getOriginal($field)),
                    'new_value' => self::display($field, $issue->getAttribute($field)),
                ]);
            }
        });
    }

    private static function display(string $field, mixed $value): ?string
    {
        if ($value === null || $value === '' || $field === 'description') {
            return null;
        }

        return match ($field) {
            'status_id' => Status::find($value)?->name,
            'assignee_id' => User::find($value)?->name,
            'sprint_id' => Sprint::find($value)?->name,
            'parent_id' => Issue::find($value)?->key,
            'due_date' => substr((string) $value, 0, 10),
            'labels' => implode(', ', (array) $value),
            default => mb_strimwidth((string) $value, 0, 250, '...'),
        };
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function status()
    {
        return $this->belongsTo(Status::class);
    }

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function reporter()
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function parent()
    {
        return $this->belongsTo(Issue::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(Issue::class, 'parent_id');
    }

    public function sprint()
    {
        return $this->belongsTo(Sprint::class);
    }

    public function comments()
    {
        return $this->hasMany(Comment::class);
    }

    public function attachments()
    {
        return $this->hasMany(Attachment::class);
    }

    public function activities()
    {
        return $this->hasMany(Activity::class);
    }
}

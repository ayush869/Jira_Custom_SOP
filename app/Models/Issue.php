<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Issue extends Model
{
    use SoftDeletes;

    public const LINKS = [
        'blocks' => ['blocks', 'is blocked by'],
        'relates' => ['relates to', 'relates to'],
        'duplicates' => ['duplicates', 'is duplicated by'],
        'clones' => ['clones', 'is cloned by'],
    ];

    public const TYPES = ['epic', 'story', 'task', 'bug', 'subtask'];

    public const PRIORITIES = ['lowest', 'low', 'medium', 'high', 'highest'];

    private const TRACKED = [
        'title' => 'Title', 'description' => 'Description', 'status_id' => 'Status', 'assignee_id' => 'Assignee',
        'priority' => 'Priority', 'type' => 'Type', 'sprint_id' => 'Sprint', 'story_points' => 'Story points',
        'due_date' => 'Due date', 'parent_id' => 'Parent', 'labels' => 'Labels', 'original_estimate' => 'Original estimate',
    ];

    protected $touches = ['project'];

    protected $fillable = [
        'project_id', 'number', 'key', 'type', 'title', 'description', 'status_id', 'priority', 'assignee_id',
        'reporter_id', 'parent_id', 'sprint_id', 'story_points', 'due_date', 'labels', 'position', 'original_estimate',
    ];

    protected function casts(): array
    {
        return ['labels' => 'array', 'due_date' => 'date:Y-m-d', 'resolved_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::saving(function (Issue $issue) {
            if ($issue->isDirty('status_id')) {
                $done = Status::whereKey($issue->status_id)->value('category') === 'done';
                $issue->resolved_at = $done ? ($issue->resolved_at ?? now()) : null;
            }
        });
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
            'original_estimate' => self::fmtTime($value),
            default => mb_strimwidth((string) $value, 0, 250, '...'),
        };
    }

    public static function fmtTime(?int $minutes): string
    {
        if (! $minutes) {
            return '0m';
        }
        $parts = ['w' => 2400, 'd' => 480, 'h' => 60, 'm' => 1];
        $out = [];
        foreach ($parts as $unit => $size) {
            if ($n = intdiv($minutes, $size)) {
                $out[] = $n.$unit;
                $minutes %= $size;
            }
        }

        return implode(' ', $out);
    }

    public static function parseTime(?string $text): ?int
    {
        if (! preg_match_all('/(\d+(?:\.\d+)?)\s*([wdhm])/i', (string) $text, $m, PREG_SET_ORDER)) {
            return is_numeric($text) ? (int) round($text * 60) : null;
        }
        $size = ['w' => 2400, 'd' => 480, 'h' => 60, 'm' => 1];

        return (int) round(array_sum(array_map(fn ($p) => $p[1] * $size[strtolower($p[2])], $m)));
    }

    public function url(): string
    {
        return route('issues.show', $this, false);
    }

    public function watch(...$userIds): void
    {
        $this->watchers()->syncWithoutDetaching(array_filter($userIds));
    }

    public function notifyWatchers(string $title, iterable $extra = []): void
    {
        AppNotification::send($this->watchers()->pluck('users.id')->merge($extra), $title, $this->url());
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

    public function watchers()
    {
        return $this->belongsToMany(User::class, 'issue_watchers');
    }

    public function outwardLinks()
    {
        return $this->hasMany(IssueLink::class, 'source_id');
    }

    public function inwardLinks()
    {
        return $this->hasMany(IssueLink::class, 'target_id');
    }

    public function worklogs()
    {
        return $this->hasMany(Worklog::class);
    }

    public function links(?iterable $visibleProjects = null): array
    {
        $with = fn ($rel) => [$rel => fn ($q) => $q->with('status:id,name,category', 'assignee:id,name')
            ->when($visibleProjects !== null, fn ($q) => $q->whereIn('project_id', $visibleProjects))];
        $out = $this->outwardLinks()->with($with('target'))->get()
            ->filter->target->map(fn ($l) => ['id' => $l->id, 'label' => self::LINKS[$l->type][0], 'type' => $l->type, 'issue' => $l->target]);
        $in = $this->inwardLinks()->with($with('source'))->get()
            ->filter->source->map(fn ($l) => ['id' => $l->id, 'label' => self::LINKS[$l->type][1], 'type' => $l->type, 'issue' => $l->source]);

        return $out->concat($in)->groupBy('label')->map->values()->all();
    }
}

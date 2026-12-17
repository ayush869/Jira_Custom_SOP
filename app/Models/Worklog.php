<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Worklog extends Model
{
    protected $fillable = ['user_id', 'minutes', 'started_on', 'note'];

    protected function casts(): array
    {
        return ['started_on' => 'date:Y-m-d'];
    }

    protected static function booted(): void
    {
        $sync = fn (Worklog $w) => Issue::withTrashed()->whereKey($w->issue_id)->update(['time_spent' => Worklog::where('issue_id', $w->issue_id)->sum('minutes')]);
        static::saved($sync);
        static::deleted($sync);
    }

    public function issue()
    {
        return $this->belongsTo(Issue::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}

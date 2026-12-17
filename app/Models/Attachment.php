<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Attachment extends Model
{
    protected $fillable = ['issue_id', 'user_id', 'name', 'path', 'size'];

    protected $hidden = ['path'];

    protected static function booted(): void
    {
        static::deleted(fn (Attachment $a) => Storage::delete($a->path));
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

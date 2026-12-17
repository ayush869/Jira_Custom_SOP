<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Status extends Model
{
    public const CATEGORIES = ['todo', 'in_progress', 'done'];

    protected $fillable = ['project_id', 'name', 'category', 'position'];

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function issues()
    {
        return $this->hasMany(Issue::class);
    }
}

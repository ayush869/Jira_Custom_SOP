<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IssueLink extends Model
{
    protected $fillable = ['source_id', 'target_id', 'type', 'user_id'];

    public function source()
    {
        return $this->belongsTo(Issue::class, 'source_id');
    }

    public function target()
    {
        return $this->belongsTo(Issue::class, 'target_id');
    }
}

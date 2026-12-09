<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PolicyVersion extends Model
{
    protected $fillable = [
        'policy_key', 'version', 'title', 'body', 'checksum',
        'published', 'published_by', 'published_at',
    ];

    protected function casts(): array
    {
        return ['published' => 'boolean', 'published_at' => 'datetime'];
    }
}

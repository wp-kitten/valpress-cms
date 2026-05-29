<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteHealthIssue extends Model
{
    protected $fillable = [
        'check_id',
        'severity',
        'meta',
        'detected_at',
    ];

    protected $casts = [
        'meta' => 'array',
        'detected_at' => 'datetime',
    ];

    public function getTitleAttribute(): string
    {
        $key = 'health.' . $this->check_id . '_title';

        return __($key) !== $key ? __($key) : $this->check_id;
    }

    public function getDescriptionAttribute(): string
    {
        $key = 'health.' . $this->check_id . '_description';

        return __($key) !== $key ? __($key) : '';
    }
}

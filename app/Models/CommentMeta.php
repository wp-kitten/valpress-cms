<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CommentMeta extends Model
{
    protected $table = 'commentmeta';

    protected $fillable = [
        'comment_id',
        'meta_key',
        'meta_value',
    ];

    public function comment()
    {
        return $this->belongsTo(Comment::class);
    }
}

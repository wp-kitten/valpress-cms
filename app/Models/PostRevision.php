<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PostRevision extends Model
{
    use HasFactory;

    protected $fillable = [
        'post_id',
        'author_id',
        'post_content',
        'post_title',
        'post_excerpt',
    ];

    public function post()
    {
        return $this->belongsTo(Post::class);
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'author_id');
    }
}

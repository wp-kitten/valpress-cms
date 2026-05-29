<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Storage;

class Media extends Model
{
    protected $fillable = [
        'filename',
        'path',
        'disk',
        'size',
        'mime_type',
        'author_id',
        'post_id',
        'alt_text',
        'caption',
        'original_name',
        'metadata',
    ];

    protected $casts = [
        'metadata' => 'array',
    ];

    public function author()
    {
        return $this->belongsTo( User::class, 'author_id' );
    }

    public function post()
    {
        return $this->belongsTo( Post::class, 'post_id' );
    }

    public function getUrlAttribute()
    {
        if ( str_starts_with( $this->path, 'http' ) ) {
            return $this->path;
        }

        return Storage::disk( $this->disk )->url( $this->path );
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Post extends Model
{
    use HasFactory, SoftDeletes;

    protected static function booted()
    {
        static::creating( function ( $post ) {
            if ( empty( $post->post_type_id ) ) {
                $postType = PostType::where( 'slug', $post->post_type ?: 'post' )->first();
                if ( $postType ) {
                    $post->post_type_id = $postType->id;
                }
            }
        } );

        static::deleting( function ( $post ) {
            if ( $post->isForceDeleting() ) {
                $post->revisions()->delete();
                $post->meta()->delete();
                $post->media()->update( [ 'post_id' => null ] );
            }
        } );
    }

    protected $attributes = [
        'post_content' => '[]',
        'post_excerpt' => '',
        'post_slug' => '',
        'comment_count' => 0,
        'post_views' => 0,
    ];

    protected $fillable = [
        'author_id',
        'post_type_id',
        'post_content',
        'post_title',
        'post_excerpt',
        'post_status',
        'comment_status',
        'post_slug',
        'post_type',
        'post_mime_type',
        'comment_count',
        'post_views',
        'published_at',
    ];

    public function type()
    {
        return $this->belongsTo( PostType::class, 'post_type_id' );
    }

    protected $casts = [
        'published_at' => 'datetime',
    ];

    public function author()
    {
        return $this->belongsTo( User::class, 'author_id' );
    }

    public function meta()
    {
        return $this->hasMany( PostMeta::class );
    }

    public function comments()
    {
        return $this->hasMany( Comment::class );
    }

    public function revisions()
    {
        return $this->hasMany( PostRevision::class );
    }

    public function translations()
    {
        return $this->belongsToMany( Post::class, 'post_translations', 'post_id', 'translation_id' )
            ->withPivot( 'locale' );
    }

    public function categories()
    {
        return $this->belongsToMany( Category::class );
    }

    public function tags()
    {
        return $this->belongsToMany( Tag::class );
    }

    public function media()
    {
        return $this->hasMany( Media::class );
    }

    /**
     * Get a meta value by key.
     */
    public function getMeta( $key )
    {
        $meta = $this->meta()->where( 'meta_key', $key )->first();
        return $meta ? $meta->meta_value : null;
    }

    /**
     * Update or create a meta value.
     */
    public function updateMeta( $key, $value )
    {
        return $this->meta()->updateOrCreate(
            [ 'meta_key' => $key ],
            [ 'meta_value' => $value ]
        );
    }

}

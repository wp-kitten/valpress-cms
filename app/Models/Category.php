<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasFactory;

    protected static function booted()
    {
        static::creating( function ( $category ) {
            if ( empty( $category->post_type_id ) ) {
                $postType = PostType::where( 'slug', request( 'for', 'post' ) )->first();
                if ( $postType ) {
                    $category->post_type_id = $postType->id;
                }
            }
        } );
    }

    protected $fillable = [ 'name', 'slug', 'description', 'parent_id', 'post_type_id' ];

    public function postType()
    {
        return $this->belongsTo( PostType::class, 'post_type_id' );
    }

    public function posts()
    {
        return $this->belongsToMany( Post::class );
    }

    public function parent()
    {
        return $this->belongsTo( Category::class, 'parent_id' );
    }

    public function children()
    {
        return $this->hasMany( Category::class, 'parent_id' );
    }
}

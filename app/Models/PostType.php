<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PostType extends Model
{
    protected $table = 'post_types';

    protected $fillable = [
        'name',
        'singular_name',
        'slug',
        'description',
        'is_core',
        'enabled',
        'menu_icon',
        'menu_order',
        'supports',
    ];

    protected $casts = [
        'is_core' => 'boolean',
        'enabled' => 'boolean',
        'supports' => 'array',
    ];

    protected $attributes = [
        'supports' => '[]',
    ];

    public function posts()
    {
        return $this->hasMany( Post::class, 'post_type', 'slug' );
    }

    public function categories()
    {
        return $this->hasMany( Category::class, 'post_type_id' );
    }

    public function tags()
    {
        return $this->hasMany( Tag::class, 'post_type_id' );
    }
}

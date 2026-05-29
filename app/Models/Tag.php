<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Tag extends Model
{
    use HasFactory;

    protected $fillable = [ 'name', 'slug', 'post_type_id' ];

    public function postType()
    {
        return $this->belongsTo( PostType::class, 'post_type_id' );
    }

    public function posts()
    {
        return $this->belongsToMany( Post::class );
    }
}

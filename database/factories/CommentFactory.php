<?php

namespace Database\Factories;

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class CommentFactory extends Factory
{
    protected $model = Comment::class;

    public function definition(): array
    {
        return [
            'post_id' => Post::factory(),
            'user_id' => User::factory(),
            'author_name' => $this->faker->name(),
            'author_email' => $this->faker->safeEmail(),
            'author_url' => $this->faker->url(),
            'author_ip' => $this->faker->ipv4(),
            'content' => $this->faker->paragraph(),
            'status' => 'approved',
            'agent' => $this->faker->userAgent(),
            'parent_id' => null,
        ];
    }
}

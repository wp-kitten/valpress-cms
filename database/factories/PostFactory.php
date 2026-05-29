<?php

namespace Database\Factories;

use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class PostFactory extends Factory
{
    protected $model = Post::class;

    public function definition(): array
    {
        $title = $this->faker->sentence();

        // Block-based content simulation
        $blocks = [
            [
                'type' => 'heading',
                'content' => $this->faker->words( 3, true ),
            ],
            [
                'type' => 'text',
                'content' => $this->faker->paragraphs( 2, true ),
            ],
            [
                'type' => 'text',
                'content' => $this->faker->paragraphs( 1, true ),
            ],
        ];

        return [
            'author_id' => User::factory(),
            'post_title' => $title,
            'post_slug' => Str::slug( $title ),
            'post_content' => json_encode( $blocks ),
            'post_excerpt' => $this->faker->paragraph(),
            'post_status' => 'publish',
            'post_type' => 'post',
            'comment_status' => 'open',
            'comment_count' => 0,
        ];
    }
}

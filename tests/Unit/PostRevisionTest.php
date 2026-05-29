<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\Post;
use App\Models\PostRevision;

class PostRevisionTest extends TestCase
{
    public function test_post_revision_relationships()
    {
        $post = new Post();
        $this->assertTrue(method_exists($post, 'revisions'), 'Post model should have revisions relationship');

        $revision = new PostRevision();
        $this->assertTrue(method_exists($revision, 'post'), 'PostRevision model should have post relationship');
        $this->assertTrue(method_exists($revision, 'author'), 'PostRevision model should have author relationship');
    }
}

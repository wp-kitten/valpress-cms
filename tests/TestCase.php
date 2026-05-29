<?php

namespace Tests;

use App\Core\PostType;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if ( $this->shouldSeedPostTypes() ) {
            PostType::all();
        }
    }

    protected function shouldSeedPostTypes(): bool
    {
        return true;
    }
}

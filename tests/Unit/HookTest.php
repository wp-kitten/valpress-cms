<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Core\Hooks;

class HookTest extends TestCase
{
    public function setUp(): void
    {
        parent::setUp();
        // Reset hooks
        $reflectionActions = new \ReflectionProperty(Hooks::class, 'actions');
        $reflectionActions->setAccessible(true);
        $reflectionActions->setValue(null, []);

        $reflectionFilters = new \ReflectionProperty(Hooks::class, 'filters');
        $reflectionFilters->setAccessible(true);
        $reflectionFilters->setValue(null, []);
    }

    public function test_add_and_do_action()
    {
        $called = false;
        add_action('test_action', function() use (&$called) {
            $called = true;
        });

        do_action('test_action');

        $this->assertTrue($called);
    }

    public function test_apply_filters()
    {
        add_filter('test_filter', function($value) {
            return $value . ' filtered';
        });

        $result = apply_filters('test_filter', 'initial');

        $this->assertEquals('initial filtered', $result);
    }

    public function test_multiple_filters_priority()
    {
        add_filter('test_priority', function($value) {
            return $value . ' second';
        }, 20);

        add_filter('test_priority', function($value) {
            return $value . ' first';
        }, 10);

        $result = apply_filters('test_priority', 'initial');

        $this->assertEquals('initial first second', $result);
    }
}

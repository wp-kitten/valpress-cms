<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Core\Hooks;

class HooksTest extends TestCase
{
    public function setUp(): void
    {
        parent::setUp();
        // Reset hooks before each test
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

    public function test_action_with_args()
    {
        $result = 0;
        add_action('test_args', function($val1, $val2) use (&$result) {
            $result = $val1 + $val2;
        }, 10, 2);

        do_action('test_args', 10, 20);

        $this->assertEquals(30, $result);
    }

    public function test_action_priorities()
    {
        $output = '';
        add_action('test_priority', function() use (&$output) {
            $output .= 'B';
        }, 20);

        add_action('test_priority', function() use (&$output) {
            $output .= 'A';
        }, 10);

        do_action('test_priority');

        $this->assertEquals('AB', $output);
    }

    public function test_apply_filters()
    {
        add_filter('test_filter', function($val) {
            return $val . ' world';
        });

        $result = apply_filters('test_filter', 'hello');

        $this->assertEquals('hello world', $result);
    }

    public function test_filter_priorities()
    {
        add_filter('test_filter_priority', function($val) {
            return $val . 'B';
        }, 20);

        add_filter('test_filter_priority', function($val) {
            return $val . 'A';
        }, 10);

        $result = apply_filters('test_filter_priority', '');

        $this->assertEquals('AB', $result);
    }

    public function test_filter_with_extra_args()
    {
        add_filter('test_filter_args', function($val, $extra) {
            return $val + $extra;
        }, 10, 2);

        $result = apply_filters('test_filter_args', 10, 5);

        $this->assertEquals(15, $result);
    }
}

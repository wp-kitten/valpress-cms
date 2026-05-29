<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Security\XssFilter;

class XssFilterTest extends TestCase
{
    public function test_clean_string()
    {
        $input = '<script>alert("xss")</script>';
        $expected = '&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;';
        $this->assertEquals($expected, XssFilter::clean($input));
    }

    public function test_clean_array()
    {
        $input = [
            'name' => '<b>John</b>',
            'email' => 'john@example.com'
        ];
        $expected = [
            'name' => '&lt;b&gt;John&lt;/b&gt;',
            'email' => 'john@example.com'
        ];
        $this->assertEquals($expected, XssFilter::clean($input));
    }

    public function test_clean_nested_array()
    {
        $input = [
            'user' => [
                'bio' => '<img src=x onerror=alert(1)>'
            ]
        ];
        $expected = [
            'user' => [
                'bio' => '&lt;img src=x onerror=alert(1)&gt;'
            ]
        ];
        $this->assertEquals($expected, XssFilter::clean($input));
    }
}

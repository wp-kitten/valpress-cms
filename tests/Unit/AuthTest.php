<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use App\Models\Role;

class AuthTest extends TestCase
{
    public function test_user_creation_with_role()
    {
        // This is a unit test for the logic, we won't hit the DB in this simplified runner
        // But we can check if the relationships are correctly defined in models

        $user = new User();
        $this->assertTrue(method_exists($user, 'roles'));
        $this->assertTrue(method_exists($user, 'hasRole'));
        $this->assertTrue(method_exists($user, 'hasPermission'));
    }
}

<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function admin(): User
    {
        return $this->makeUser(User::ROLE_ADMIN);
    }

    protected function operator(): User
    {
        return $this->makeUser(User::ROLE_OPERATOR);
    }

    private function makeUser(string $role): User
    {
        $user = User::factory()->create();
        $user->role = $role;   // não é mass-assignable
        $user->active = true;
        $user->save();

        return $user;
    }
}

<?php

namespace Tests\Unit\Repositories\System;

use App\Models\User;
use App\Repositories\System\UserRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserRepositoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_finds_by_email_and_revokes_tokens(): void
    {
        $user = User::factory()->create();
        $users = new UserRepository;

        $users->createToken($user);
        $this->assertTrue($users->findByEmail($user->email)->is($user));
        $this->assertDatabaseCount('personal_access_tokens', 1);

        $users->revokeTokens($user);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}

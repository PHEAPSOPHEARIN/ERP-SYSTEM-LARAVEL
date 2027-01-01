<?php

namespace Tests\Feature\Api\V1\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_the_first_registration_is_super_admin(): void
    {
        $body = ['name' => 'A', 'email' => 'a@example.test', 'password' => 'secret123'];
        $this->postJson('/api/v1/auth/register', $body)->assertCreated()->assertJsonPath('user.role', 'super-admin');
        $this->postJson('/api/v1/auth/register', ['email' => 'b@example.test', 'role' => 'admin'] + $body)
            ->assertCreated()->assertJsonPath('user.role', 'user');
        $this->postJson('/api/v1/auth/login', ['email' => 'a@example.test', 'password' => 'wrong'])->assertStatus(422);
    }

    public function test_login_me_and_logout(): void
    {
        $user = User::factory()->create(['password' => 'secret123']);

        $token = $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'secret123'])->assertOk()->json('access_token');
        $this->withToken($token)->getJson('/api/v1/auth/me')->assertOk()->assertJsonPath('uuid', $user->uuid);
        $this->withToken($token)->postJson('/api/v1/auth/logout')->assertNoContent();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}

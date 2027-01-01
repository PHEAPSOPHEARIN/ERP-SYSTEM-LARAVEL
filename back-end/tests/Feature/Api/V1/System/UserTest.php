<?php

namespace Tests\Feature\Api\V1\System;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_manages_users_within_limits(): void
    {
        $this->actAs('admin');
        $owner = User::factory()->create(['role' => 'super-admin']);
        $user = User::factory()->create();
        $user->createToken('web');

        $this->getJson('/api/v1/users')->assertOk()->assertJsonCount(3);
        $this->patchJson("/api/v1/users/{$owner->uuid}", ['name' => 'X'])->assertForbidden();
        $this->deleteJson("/api/v1/users/{$owner->uuid}")->assertForbidden();
        $this->patchJson("/api/v1/users/{$user->uuid}", ['is_active' => false])->assertOk()->assertJsonPath('is_active', false);
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->deleteJson("/api/v1/users/{$user->uuid}")->assertNoContent();
        $this->assertModelMissing($user);
    }
}

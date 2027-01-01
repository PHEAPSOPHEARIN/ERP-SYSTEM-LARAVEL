<?php

namespace Tests\Feature\Api\V1;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    public function test_roles_limit_access(): void
    {
        $this->actAs('user');
        $this->getJson('/api/v1/products')->assertForbidden();

        $this->actAs('viewer');
        $this->getJson('/api/v1/products')->assertOk();
        $this->postJson('/api/v1/customers', ['name' => 'x'])->assertForbidden();
        $this->getJson('/api/v1/payrolls')->assertForbidden();
        $this->getJson('/api/v1/dashboard')->assertOk()->assertJsonMissingPath('income');

        $admin = $this->actAs('admin');
        $this->patchJson("/api/v1/users/{$admin->uuid}", ['role' => 'super-admin'])->assertStatus(422);
    }

    public function test_guests_are_rejected(): void
    {
        $this->getJson('/api/v1/products')->assertUnauthorized();
    }
}

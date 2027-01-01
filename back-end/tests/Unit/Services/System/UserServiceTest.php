<?php

namespace Tests\Unit\Services\System;

use App\Models\User;
use App\Repositories\System\UserRepository;
use App\Services\System\UserService;
use Mockery\MockInterface;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class UserServiceTest extends TestCase
{
    private function user(int $id, string $role): User
    {
        return (new User)->forceFill(['id' => $id, 'role' => $role, 'is_active' => true]);
    }

    public function test_admin_cannot_promote_anyone_to_super_admin(): void
    {
        $users = $this->mock(UserRepository::class, fn (MockInterface $mock) => $mock->shouldNotReceive('update'));

        $this->expectException(HttpException::class);

        (new UserService($users))->update($this->user(1, 'admin'), $this->user(2, 'viewer'), ['role' => 'super-admin']);
    }

    public function test_nobody_can_delete_their_own_account(): void
    {
        $users = $this->mock(UserRepository::class, fn (MockInterface $mock) => $mock->shouldNotReceive('delete'));
        $actor = $this->user(1, 'admin');

        $this->expectException(HttpException::class);

        (new UserService($users))->delete($actor, $actor);
    }
}

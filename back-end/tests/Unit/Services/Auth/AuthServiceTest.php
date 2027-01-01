<?php

namespace Tests\Unit\Services\Auth;

use App\Models\User;
use App\Repositories\System\UserRepository;
use App\Services\Auth\AuthService;
use Mockery\MockInterface;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class AuthServiceTest extends TestCase
{
    public function test_first_account_becomes_super_admin(): void
    {
        $users = $this->mock(UserRepository::class, function (MockInterface $mock): void {
            $mock->shouldReceive('exists')->andReturnFalse();
            $mock->shouldReceive('create')->once()->withArgs(fn (array $data): bool => $data['role'] === 'super-admin')->andReturn(new User);
            $mock->shouldReceive('fresh')->andReturn(new User);
            $mock->shouldReceive('createToken')->andReturn('token');
        });

        $session = (new AuthService($users))->register(['name' => 'A', 'email' => 'a@example.test', 'password' => 'secret123']);

        $this->assertSame('token', $session['access_token']);
    }

    public function test_disabled_account_cannot_log_in(): void
    {
        $users = $this->mock(UserRepository::class, function (MockInterface $mock): void {
            $mock->shouldReceive('findByEmail')->andReturn(new User(['password' => 'secret123', 'is_active' => false]));
            $mock->shouldNotReceive('createToken');
        });

        $this->expectException(HttpException::class);

        (new AuthService($users))->login('a@example.test', 'secret123');
    }
}

<?php

namespace App\Services\Auth;

use App\Models\User;
use App\Repositories\System\UserRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthService
{
    public function __construct(private UserRepository $users) {}

    /**
     * @param  array{name: string, email: string, password: string}  $data
     * @return array{user: User, access_token: string}
     */
    public function register(array $data): array
    {
        // The first account owns the system; later ones wait for an admin to give them a role.
        $user = DB::transaction(fn (): User => $this->users->create($data + ['role' => $this->users->exists() ? 'user' : 'super-admin']));

        return $this->session($user);
    }

    /**
     * @return array{user: User, access_token: string}
     */
    public function login(string $email, string $password): array
    {
        $user = $this->users->findByEmail($email);

        // 422, not 401: the front-end treats 401 as an expired session and reloads the page.
        abort_unless($user && $user->is_active && Hash::check($password, $user->password), 422, 'Invalid credentials');

        return $this->session($user);
    }

    public function logout(User $user): void
    {
        $this->users->deleteCurrentToken($user);
    }

    /**
     * @return array{user: User, access_token: string}
     */
    private function session(User $user): array
    {
        return ['user' => $this->users->fresh($user), 'access_token' => $this->users->createToken($user)];
    }
}

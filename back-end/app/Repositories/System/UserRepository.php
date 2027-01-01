<?php

namespace App\Repositories\System;

use App\Models\User;
use App\Repositories\Repository;

class UserRepository extends Repository
{
    protected string $model = User::class;

    public function findByEmail(string $email): ?User
    {
        return User::where('email', $email)->first();
    }

    public function exists(): bool
    {
        return User::exists();
    }

    public function revokeTokens(User $user): void
    {
        $user->tokens()->delete();
    }

    public function createToken(User $user): string
    {
        return $user->createToken('web', ['*'], now()->addDays(7))->plainTextToken;
    }

    public function deleteCurrentToken(User $user): void
    {
        $user->currentAccessToken()->delete();
    }
}

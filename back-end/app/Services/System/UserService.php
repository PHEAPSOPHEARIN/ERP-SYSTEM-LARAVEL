<?php

namespace App\Services\System;

use App\Models\User;
use App\Repositories\System\UserRepository;
use Illuminate\Database\Eloquent\Collection;

class UserService
{
    public function __construct(private UserRepository $users) {}

    public function list(): Collection
    {
        return $this->users->all();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(User $actor, User $user, array $data): User
    {
        abort_if($actor->is($user) && (isset($data['role']) && $data['role'] !== $user->role || isset($data['is_active']) && ! $data['is_active']), 422, 'You cannot change your own role or disable yourself.');
        abort_if($actor->role !== 'super-admin' && ($user->role === 'super-admin' || ($data['role'] ?? null) === 'super-admin'), 403, 'Only a super-admin can manage super-admins.');

        $this->users->update($user, $data);
        if (! $user->is_active) {
            $this->users->revokeTokens($user);
        }

        return $user;
    }

    public function delete(User $actor, User $user): void
    {
        abort_if($actor->is($user), 422, 'You cannot delete yourself.');
        abort_if($user->role === 'super-admin' && $actor->role !== 'super-admin', 403, 'Only a super-admin can manage super-admins.');

        $this->users->revokeTokens($user);
        $this->users->delete($user);
    }
}

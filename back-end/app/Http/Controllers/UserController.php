<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index()
    {
        return User::latest('id')->get();
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'role' => ['sometimes', Rule::in(User::ROLES)],
            'is_active' => 'sometimes|boolean',
        ]);

        $actor = $request->user();
        abort_if($actor->is($user) && (isset($data['role']) && $data['role'] !== $user->role || isset($data['is_active']) && ! $data['is_active']), 422, 'You cannot change your own role or disable yourself.');
        abort_if($actor->role !== 'super-admin' && ($user->role === 'super-admin' || ($data['role'] ?? null) === 'super-admin'), 403, 'Only a super-admin can manage super-admins.');

        $user->update($data);
        if (! $user->is_active) {
            $user->tokens()->delete();
        }

        return $user;
    }

    public function destroy(Request $request, User $user)
    {
        abort_if($request->user()->is($user), 422, 'You cannot delete yourself.');
        abort_if($user->role === 'super-admin' && $request->user()->role !== 'super-admin', 403, 'Only a super-admin can manage super-admins.');

        $user->tokens()->delete();
        $user->delete();

        return response()->noContent();
    }
}

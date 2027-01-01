<?php

namespace App\Http\Controllers\Api\V1\System;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\System\UserService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function __construct(private UserService $users) {}

    public function index(): Collection
    {
        return $this->users->list();
    }

    public function update(Request $request, User $user): User
    {
        $data = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'role' => ['sometimes', Rule::in(User::ROLES)],
            'is_active' => 'sometimes|boolean',
        ]);

        return $this->users->update($request->user(), $user, $data);
    }

    public function destroy(Request $request, User $user): Response
    {
        $this->users->delete($request->user(), $user);

        return response()->noContent();
    }
}

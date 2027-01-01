<?php

namespace App\Http\Controllers\Api\V1\System;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\System\UpdateUserRequest;
use App\Http\Resources\Api\V1\System\UserResource;
use App\Models\User;
use App\Services\System\UserService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class UserController extends Controller
{
    public function __construct(private UserService $users) {}

    public function index(): AnonymousResourceCollection
    {
        return UserResource::collection($this->users->list());
    }

    public function update(UpdateUserRequest $request, User $user): UserResource
    {
        return UserResource::make($this->users->update($request->user(), $user, $request->validated()));
    }

    public function destroy(Request $request, User $user): Response
    {
        $this->users->delete($request->user(), $user);

        return response()->noContent();
    }
}

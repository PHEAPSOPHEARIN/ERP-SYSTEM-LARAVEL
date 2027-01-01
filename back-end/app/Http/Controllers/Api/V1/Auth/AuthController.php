<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Auth\LoginRequest;
use App\Http\Requests\Api\V1\Auth\RegisterRequest;
use App\Http\Resources\Api\V1\System\UserResource;
use App\Models\User;
use App\Services\Auth\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AuthController extends Controller
{
    public function __construct(private AuthService $auth) {}

    public function register(RegisterRequest $request): JsonResponse
    {
        return response()->json($this->session($this->auth->register($request->validated())), 201);
    }

    /**
     * @return array{user: UserResource, access_token: string}
     */
    public function login(LoginRequest $request): array
    {
        $data = $request->validated();

        return $this->session($this->auth->login($data['email'], $data['password']));
    }

    public function me(Request $request): UserResource
    {
        return UserResource::make($request->user());
    }

    public function logout(Request $request): Response
    {
        $this->auth->logout($request->user());

        return response()->noContent();
    }

    /**
     * @param  array{user: User, access_token: string}  $session
     * @return array{user: UserResource, access_token: string}
     */
    private function session(array $session): array
    {
        return ['user' => UserResource::make($session['user']), 'access_token' => $session['access_token']];
    }
}

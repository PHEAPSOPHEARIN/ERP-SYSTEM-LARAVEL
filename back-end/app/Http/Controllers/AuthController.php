<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
        ]);

        // The first account owns the system; later ones wait for an admin to give them a role.
        $user = DB::transaction(fn () => User::create($data + ['role' => User::exists() ? 'user' : 'super-admin']));

        return response()->json($this->session($user), 201);
    }

    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        $user = User::where('email', $data['email'])->first();

        // 422, not 401: the front-end treats 401 as an expired session and reloads the page.
        abort_unless($user && $user->is_active && Hash::check($data['password'], $user->password), 422, 'Invalid credentials');

        return $this->session($user);
    }

    public function me(Request $request)
    {
        return $request->user();
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }

    private function session(User $user): array
    {
        return ['user' => $user->fresh(), 'access_token' => $user->createToken('web', ['*'], now()->addDays(7))->plainTextToken];
    }
}

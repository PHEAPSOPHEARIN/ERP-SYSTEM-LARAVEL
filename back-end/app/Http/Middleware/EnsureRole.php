<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureRole
{
    public const ADMINS = 'role:super-admin,admin';

    public const MANAGERS = self::ADMINS.',manager';

    public const WRITERS = self::MANAGERS.',editor';

    public const READERS = self::WRITERS.',viewer';

    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $user = $request->user();
        abort_unless($user && $user->is_active && in_array($user->role, $roles, true), 403, 'You do not have permission.');

        return $next($request);
    }
}

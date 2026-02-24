<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * @param  array<int, string>  $roles
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if ($user === null) {
            abort(401);
        }

        $roleValue = $user->role instanceof UserRole ? $user->role->value : (string) $user->role;

        if (! in_array($roleValue, $roles, true)) {
            abort(403, 'Forbidden.');
        }

        return $next($request);
    }
}

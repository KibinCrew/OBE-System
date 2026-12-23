<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;

class Role
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $user = $request->user();
        abort_unless($user->active && in_array($user->role, $roles), 403, 'Not allowed for your role');
        return $next($request);
    }
}

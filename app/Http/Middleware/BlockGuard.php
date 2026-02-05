<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class BlockGuard
{
    /**
     * Handle an incoming request.
     * 
     * BLOCKS Guard/Security/Watchman users from accessing any hospital operations.
     * Only allows: login, logout, profile (optional), password change (optional)
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!auth()->check()) {
            return $next($request);
        }

        $user = auth()->user();
        $role = strtolower(trim($user->role ?? ''));

        // Check if user is Guard, Security, or Watchman
        $isGuard = in_array($role, ['guard', 'security', 'watchman'], true);

        if ($isGuard) {
            // Get current route name
            $routeName = $request->route()?->getName();
            
            // Allow only these routes for Guards
            $allowedRoutes = [
                'login',
                'logout',
                'guard.restricted', // Allow access to restricted page itself
                'profile.show',
                'profile.update',
                'password.change',
                'password.update',
            ];

            // If trying to access a restricted route, redirect to restricted page
            if (!in_array($routeName, $allowedRoutes, true)) {
                return redirect()->route('guard.restricted');
            }
        }

        return $next($request);
    }
}

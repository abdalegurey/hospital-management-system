<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Hospital lab, surgery, ward, and admission modules are not part of the pharmacy role.
 */
class DenyPharmacist
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && $user->role === 'Pharmacist') {
            abort(403, 'Access denied. Pharmacy staff cannot access this section.');
        }

        return $next($request);
    }
}

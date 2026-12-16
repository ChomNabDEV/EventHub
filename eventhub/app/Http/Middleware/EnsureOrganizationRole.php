<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOrganizationRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $role = (string) $request->attributes->get('organizationRole', '');
        abort_unless(in_array($role, $roles, true), 403, 'Your organization role cannot perform this action.');

        return $next($request);
    }
}

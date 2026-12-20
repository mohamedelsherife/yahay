<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps a logged-in admin away from guest-only pages such as the admin login form.
 */
class RedirectIfAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->session()->has('admin_id')) {
            return redirect()->route('admin.dashboard');
        }

        return $next($request);
    }
}

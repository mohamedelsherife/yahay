<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps a logged-in student away from guest-only pages such as the student login form.
 */
class RedirectIfStudent
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->session()->has('student_id')) {
            return redirect()->route('student.courses');
        }

        return $next($request);
    }
}

<?php

namespace App\Http\Middleware;

use App\Models\Student;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureStudent
{
    public function handle(Request $request, Closure $next): Response
    {
        $studentId = $request->session()->get('student_id');

        if (! $studentId || ! Student::whereKey($studentId)->exists()) {
            $request->session()->forget(['student_id', 'student_name']);

            return redirect()->route('student.login');
        }

        return $next($request);
    }
}

<?php

use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureStudent;
use App\Http\Middleware\RedirectIfAdmin;
use App\Http\Middleware\RedirectIfStudent;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin' => EnsureAdmin::class,
            'admin.guest' => RedirectIfAdmin::class,
            'student' => EnsureStudent::class,
            'student.guest' => RedirectIfStudent::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // A form that was sent the wrong way or after its session expired: go back to it with a message instead of an error page.
        $exceptions->render(function (MethodNotAllowedHttpException|TokenMismatchException $e, Request $request) {
            if ($request->expectsJson() || $request->isMethod('GET')) {
                return null;
            }

            $message = $e instanceof TokenMismatchException
                ? 'Your session expired before the form was sent. Please check your data and submit again.'
                : 'That form could not be submitted. Please reload the page and try again.';

            return redirect()->back()
                ->withInput($request->except(['_token', '_method', 'password', 'password_confirmation']))
                ->with('error', $message);
        });
    })->create();

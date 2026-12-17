<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\AuthenticateSession;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [AuthenticateSession::class, SecurityHeaders::class, HandleInertiaRequests::class]);
        $middleware->trustHosts(at: fn () => array_filter([parse_url((string) config('app.url'), PHP_URL_HOST)]));
        $middleware->redirectGuestsTo('/login');
        $middleware->redirectUsersTo('/');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['current_password', 'password', 'password_confirmation', 'code', 'recovery_code']);
        $exceptions->render(function (HttpException $e, Request $request) {
            if (! $request->header('X-Inertia')) {
                return null;
            }

            return match ($e->getStatusCode()) {
                429 => back()->withErrors(['email' => 'Too many attempts. Please wait a minute and try again.'])->with('error', 'Too many requests. Please slow down.'),
                419 => back()->with('error', 'Your session expired. Please refresh the page and try again.'),
                403, 422 => back()->with('error', $e->getMessage() ?: 'Action not allowed.'),
                default => null,
            };
        });
    })->create();

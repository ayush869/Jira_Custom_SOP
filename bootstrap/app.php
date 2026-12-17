<?php

use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [HandleInertiaRequests::class]);
        $middleware->redirectGuestsTo('/login');
        $middleware->redirectUsersTo('/');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (HttpException $e, Request $request) {
            if ($request->header('X-Inertia') && $e->getStatusCode() === 429) {
                return back()->withErrors(['email' => 'Too many attempts. Please wait a minute and try again.'])->with('error', 'Too many requests. Please slow down.');
            }
            if ($request->header('X-Inertia') && in_array($e->getStatusCode(), [403, 422])) {
                return back()->with('error', $e->getMessage() ?: 'Action not allowed.');
            }
        });
    })->create();

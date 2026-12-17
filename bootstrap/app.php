<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;
use App\Http\Middleware\ExpectJsonForTaskImages;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // User yang sudah login & membuka /login atau /register diarahkan ke Boards
        $middleware->prepend(ExpectJsonForTaskImages::class);
        $middleware->redirectUsersTo(fn () => route('boards.index'));
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (HttpException $e, Request $request) {
            if ($e->getStatusCode() !== 419 || $request->expectsJson()) {
                return null;
            }

            $message = 'Sesi Anda sudah berakhir. Silakan coba kirim ulang formulirnya.';

            if ($request->is('register')) {
                return redirect()->route('register')
                    ->withInput($request->except('password', 'password_confirmation', '_token'))
                    ->with('error', $message);
            }

            if ($request->is('login') || $request->user() === null) {
                return redirect()->route('login')
                    ->withInput($request->only('email'))
                    ->with('error', $message);
            }

            return null;
        });
    })->create();

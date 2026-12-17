<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ExpectJsonForTaskImages
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('tasks/*/images', 'tasks/*/images/*')) {
            $request->headers->set('Accept', 'application/json');
        }

        return $next($request);
    }
}
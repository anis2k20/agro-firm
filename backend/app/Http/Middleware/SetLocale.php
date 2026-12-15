<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && in_array($user->locale, ['bn', 'en'], true)) {
            app()->setLocale($user->locale);
        }

        return $next($request);
    }
}

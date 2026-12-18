<?php

namespace App\Http\Middleware;

use App\Models\CustomerAccount;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePortalCustomer
{
    public function handle(Request $request, Closure $next): Response
    {
        $account = $request->user();

        if (! $account instanceof CustomerAccount) {
            throw new AuthenticationException;
        }

        if (! $account->is_active) {
            throw new AuthenticationException;
        }

        $token = $account->currentAccessToken();

        if ($token === null || ! $account->tokenCan('portal')) {
            throw new AuthenticationException;
        }

        $customer = $account->customer;

        if ($customer === null || ! $customer->is_active) {
            throw new AuthenticationException;
        }

        return $next($request);
    }
}

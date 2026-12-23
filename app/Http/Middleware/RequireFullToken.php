<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps limited API keys out of the general API.
 *
 * Authenticating a token says whose it is, not what it may do. The recipe key
 * handed to SparkyFitness authenticates like any other, so without this check
 * it could also read every bill and account. Browser sessions carry no
 * personal access token and pass.
 */
class RequireFullToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->user()?->currentAccessToken();

        abort_if($token instanceof PersonalAccessToken && $token->cant('*'), 403, 'This token is limited to its own endpoints.');

        return $next($request);
    }
}

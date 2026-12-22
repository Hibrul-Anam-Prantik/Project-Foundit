<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsNotBanned
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $activeBan = $user?->banRecords()->active()->latest('starts_at')->first();

        if ($activeBan) {
            $message = $activeBan->expires_at
                ? 'Your account is banned from submitting reports or claims until '.$activeBan->expires_at->format('M j, Y g:i A').'.'
                : 'Your account is permanently banned from submitting reports or claims.';

            abort(403, $message);
        }

        return $next($request);
    }
}

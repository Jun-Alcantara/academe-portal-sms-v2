<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Scrambles the copy of each page the browser keeps, where it can.
 *
 * Pages here are swapped in without a reload, so every entry in the browser's
 * history carries its own copy of what was on screen. Pressing Back replays
 * that copy and never asks the server — which is how a signed-out dashboard
 * can reappear. Scrambling each copy with a key that signing out throws away
 * is what makes those old entries unreadable, so the browser has to ask the
 * server again and gets sent to the sign-in page.
 *
 * The scrambling needs the browser's own crypto, which it only offers over a
 * secure connection. Asked for without one it raises an error that stops the
 * page working at all, so this leaves it off rather than breaking plain HTTP.
 * In practice that means it protects production and not a plain local address
 * — run the local site over HTTPS to see the real behaviour.
 */
class EncryptHistoryWhenSecure
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isSecure()) {
            Inertia::encryptHistory();
        }

        return $next($request);
    }
}

<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VendorMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->user()) {
            return redirect()->guest(route('vendor.login.view'));
        }

        if ($request->user()->role !== 'vendor') {
            abort(403, 'Unauthorized. Vendor access required.');
        }

        return $next($request);
    }
}

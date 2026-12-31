<?php

namespace Paymenter\Extensions\Others\Roost;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Only whoever may change the extensions of the shop comes to Loupe. */
final class Owner
{
    public function handle(Request $request, Closure $next): Response
    {
        Web::owner($request);

        return $next($request);
    }
}

<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSanctumStatefulHost
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $domains = collect(config('sanctum.stateful', []))
            ->flatMap(fn (string $domain) => array_map('trim', explode(',', $domain)))
            ->filter()
            ->push($request->getHost())
            ->push($request->headers->get('origin')
                ? parse_url((string) $request->headers->get('origin'), PHP_URL_HOST)
                : null)
            ->filter()
            ->unique()
            ->values()
            ->all();

        config(['sanctum.stateful' => $domains]);

        return $next($request);
    }
}

<?php

namespace App\Http\Middleware;

use App\Services\BookingService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Stand-in for the every-minute scheduler on hosts that can't run one:
 * after the response is sent, cancel unpaid bookings whose hold ran out.
 */
class ReleaseExpiredHolds
{
    public function __construct(private BookingService $bookings) {}

    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        if (! config('sportsmate.release_holds_on_request')) {
            return;
        }
        try {
            if (Cache::add('sportsmate:holds-released', true, 60)) {
                $this->bookings->releaseExpiredHolds();
            }
        } catch (\Throwable $e) {
            report($e); // never break a response that was already sent
        }
    }
}

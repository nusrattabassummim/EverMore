<?php

namespace App\Http\Middleware;

use App\Services\AuctionService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Closes ended auctions before a page loads, so results are correct even when
 * the Laravel scheduler is not running (for example on a student laptop).
 */
class CloseEndedAuctions
{
    public function __construct(private readonly AuctionService $auctionService)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $this->auctionService->closeEnded();

        return $next($request);
    }
}

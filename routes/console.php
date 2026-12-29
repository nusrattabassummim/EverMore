<?php

use App\Services\AuctionService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('auctions:close', function (AuctionService $auctionService) {
    $this->info("Ended auctions processed: {$auctionService->closeEnded()}");
})->purpose('Close ended auctions and create an order for each winner');

Schedule::command('auctions:close')->everyMinute();

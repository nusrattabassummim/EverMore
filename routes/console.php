<?php

use App\Models\User;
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

Artisan::command('moderator:add {email}', function (string $email) {
    $user = User::firstWhere('email', $email);

    if ($user === null) {
        $this->error('No account uses that email address.');

        return 1;
    }

    $user->forceFill(['is_moderator' => true])->save();
    $this->info("{$user->name} is now a moderator.");

    return 0;
})->purpose('Give an existing account the moderator role');

Artisan::command('moderator:remove {email}', function (string $email) {
    $user = User::firstWhere('email', $email);

    if ($user === null) {
        $this->error('No account uses that email address.');

        return 1;
    }

    $user->forceFill(['is_moderator' => false])->save();
    $this->info("{$user->name} is no longer a moderator.");

    return 0;
})->purpose('Take the moderator role away from an account');

Schedule::command('auctions:close')->everyMinute();

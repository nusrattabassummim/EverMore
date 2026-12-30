<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_data_is_created_once_and_never_outside_a_local_computer(): void
    {
        Storage::fake('public');

        $this->seed(DemoSeeder::class);
        $this->seed(DemoSeeder::class);

        $this->assertSame(4, User::count());
        $this->assertTrue(User::firstWhere('email', 'moderator@demo.test')->isModerator());
        $this->assertSame('5.0', User::firstWhere('email', 'seller@demo.test')->sellerRating());

        $this->app['env'] = 'production';
        $this->expectException(RuntimeException::class);
        $this->app->make(DemoSeeder::class)->run(...array_map($this->app->make(...), [
            \App\Services\OrderService::class, \App\Services\AuctionService::class,
            \App\Services\BidService::class, \App\Services\ShipmentService::class,
        ]));
    }
}

<?php

namespace Tests\Feature;

use App\Models\Auction;
use App\Models\Listing;
use App\Models\ListingReport;
use App\Models\Order;
use App\Models\User;
use App\Services\BidService;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModerationTest extends TestCase
{
    use RefreshDatabase;

    private function moderator(): User
    {
        return User::factory()->create(['is_moderator' => true]);
    }

    private function report(Listing $listing, ?User $reporter = null): ListingReport
    {
        return ListingReport::create([
            'listing_id' => $listing->id, 'reporter_id' => ($reporter ?? User::factory()->create())->id, 'reason' => 'pricing',
        ])->refresh();
    }

    public function test_user_reports_a_listing_once_with_a_valid_reason(): void
    {
        $listing = Listing::factory()->create();
        $url = route('reports.store', $listing);

        $this->post($url, ['reason' => 'pricing'])->assertRedirect(route('login'));
        $this->actingAs($listing->seller)->post($url, ['reason' => 'pricing'])->assertForbidden();

        $this->actingAs(User::factory()->create())->get(route('reports.create', $listing))->assertOk();
        $this->post($url, ['reason' => 'nonsense'])->assertSessionHasErrors('reason');
        $this->post($url, ['reason' => 'other'])->assertSessionHasErrors('details');
        $this->post($url, ['reason' => 'pricing', 'details' => 'Asked for more money'])->assertSessionHas('success');
        $this->post($url, ['reason' => 'pricing'])->assertSessionHas('error');

        $this->assertDatabaseCount('listing_reports', 1);
    }

    public function test_only_moderators_reach_the_dashboard_and_nobody_can_promote_themselves(): void
    {
        $listing = Listing::factory()->create(['title' => 'Reported Radio']);
        $report = $this->report($listing);
        $user = User::factory()->create();

        $this->get(route('moderation.index'))->assertRedirect(route('login'));
        $this->actingAs($user)->get(route('moderation.index'))->assertForbidden();
        $this->patch(route('moderation.decide', $report), ['action' => 'dismiss'])->assertForbidden();
        $this->patch(route('moderation.restore', $listing))->assertForbidden();
        $this->patch(route('profile.update'), ['name' => 'X', 'email' => $user->email, 'is_moderator' => 1]);
        $this->assertFalse($user->fresh()->isModerator());

        $this->actingAs($this->moderator())->get(route('moderation.index'))->assertOk()->assertSee('Reported Radio');
    }

    public function test_removing_a_listing_hides_it_locks_it_and_closes_all_reports(): void
    {
        $listing = Listing::factory()->create();
        $request = app(OrderService::class)->requestPurchase(User::factory()->create(), $listing);
        $report = $this->report($listing);
        $second = $this->report($listing);
        $url = route('moderation.decide', $report);

        $this->actingAs($this->moderator())->patch($url, ['action' => 'remove'])->assertSessionHasErrors('note');
        $this->patch($url, ['action' => 'remove', 'note' => 'Wrong price'])->assertSessionHas('success');
        $this->patch($url, ['action' => 'dismiss'])->assertSessionHas('error');

        $this->assertSame(Listing::STATUS_REMOVED, $listing->fresh()->status);
        $this->assertSame(Order::STATUS_CANCELLED, $request->fresh()->status);
        $this->assertSame(ListingReport::STATUS_RESOLVED, $second->fresh()->status);
        $this->assertDatabaseCount('moderation_actions', 1);
        $this->assertStringContainsString('Wrong price', $listing->seller->notifications()->first()->data['message']);
        $this->assertSame(1, $second->reporter->notifications()->count());

        $this->actingAs($listing->seller)->patch(route('seller.listings.status', $listing), ['status' => 'active'])->assertSessionHas('error');
        $this->get(route('seller.listings.edit', $listing))->assertForbidden();
        $this->get(route('auctions.create', $listing))->assertForbidden();
        $this->get(route('seller.listings.index'))->assertOk()->assertSee('Removed by moderator');
        $this->actingAs(User::factory()->create())->get(route('listings.show', $listing))->assertForbidden();
    }

    public function test_removing_an_auction_item_stops_the_auction_and_tells_the_bidders(): void
    {
        $listing = Listing::factory()->create(['sale_type' => Listing::SALE_AUCTION, 'price' => 100]);
        $auction = Auction::factory()->create([
            'listing_id' => $listing->id, 'original_price' => 900, 'starting_price' => 100, 'min_increment' => 10,
        ]);
        $bidder = User::factory()->create();
        app(BidService::class)->place($bidder, $auction, '100');

        $this->actingAs($this->moderator())
            ->patch(route('moderation.decide', $this->report($listing)), ['action' => 'remove', 'note' => 'Fake item'])
            ->assertSessionHas('success');

        $listing->refresh();
        $this->assertSame([Listing::STATUS_REMOVED, Listing::SALE_FIXED, '900.00'], [$listing->status, $listing->sale_type, $listing->price]);
        $this->assertSame(Auction::STATUS_CANCELLED, $auction->fresh()->status);
        $this->assertSame('Auction stopped', $bidder->notifications()->first()->data['title']);

        $this->travel(40)->days();
        $this->artisan('auctions:close')->assertSuccessful();
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_sold_items_and_own_listings_cannot_be_removed_but_a_seller_can_be_warned(): void
    {
        $orders = app(OrderService::class);
        $listing = Listing::factory()->create();
        $order = $orders->confirm($orders->requestPurchase(User::factory()->create(), $listing));
        $moderator = $this->moderator();
        $report = $this->report($listing);

        $this->actingAs($moderator)->patch(route('moderation.decide', $report), ['action' => 'remove', 'note' => 'x'])->assertSessionHas('error');
        $this->assertTrue($report->fresh()->isOpen());
        $this->assertSame(Order::STATUS_CONFIRMED, $order->fresh()->status);

        $this->patch(route('moderation.decide', $report), ['action' => 'warn', 'note' => 'Be honest'])->assertSessionHas('success');
        $this->assertTrue($listing->seller->notifications()->get()->pluck('data.title')->contains('Warning from a moderator'));

        $own = $this->report(Listing::factory()->create(['user_id' => $moderator->id]));
        $this->patch(route('moderation.decide', $own), ['action' => 'dismiss'])->assertSessionHas('error');
    }

    public function test_dismissed_report_changes_nothing_and_a_removed_listing_can_be_restored(): void
    {
        $listing = Listing::factory()->create();
        $moderator = $this->moderator();

        $this->actingAs($moderator)->patch(route('moderation.decide', $this->report($listing)), ['action' => 'dismiss'])->assertSessionHas('success');
        $this->assertTrue($listing->fresh()->isActive());
        $this->assertSame(0, $listing->seller->notifications()->count());
        $this->patch(route('moderation.restore', $listing))->assertSessionHas('error');

        $this->patch(route('moderation.decide', $this->report($listing)), ['action' => 'remove', 'note' => 'Mistake']);
        $this->get(route('moderation.index', ['show' => 'closed']))->assertOk()->assertSee('Restore listing');
        $this->patch(route('moderation.restore', $listing))->assertSessionHas('success');
        $this->assertSame(Listing::STATUS_INACTIVE, $listing->fresh()->status);
    }

    public function test_moderator_role_is_granted_and_removed_by_command_and_reporters_can_delete_their_account(): void
    {
        $user = User::factory()->create();
        $this->artisan('moderator:add', ['email' => 'nobody@example.com'])->assertFailed();
        $this->artisan('moderator:add', ['email' => $user->email])->assertSuccessful();
        $this->assertTrue($user->fresh()->isModerator());
        $this->artisan('moderator:remove', ['email' => $user->email])->assertSuccessful();
        $this->assertFalse($user->fresh()->isModerator());

        $report = $this->report(Listing::factory()->create(), $user);
        $this->actingAs($user)->delete(route('profile.destroy'), ['password' => 'password'])->assertRedirect('/');
        $this->assertNull($report->fresh()->reporter_id);
        $this->actingAs($this->moderator())->get(route('moderation.index'))->assertOk()->assertSee('a deleted account');
    }
}

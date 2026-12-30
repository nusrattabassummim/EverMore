<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\CourierProvider;
use App\Models\DeliveryEvent;
use App\Models\Listing;
use App\Models\ListingReport;
use App\Models\Order;
use App\Models\Shipment;
use App\Models\User;
use App\Services\AuctionService;
use App\Services\BidService;
use App\Services\OrderService;
use App\Services\ShipmentService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Sample accounts and products for showing the project on a local computer.
 * Run it with: php artisan db:seed --class=DemoSeeder
 */
class DemoSeeder extends Seeder
{
    private const PASSWORD = 'password';

    public function run(OrderService $orders, AuctionService $auctions, BidService $bids, ShipmentService $shipments): void
    {
        // These accounts have a public password, so they must never reach a real website.
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('DemoSeeder may only run on a local computer.');
        }

        if (User::where('email', 'seller@demo.test')->exists()) {
            $this->command?->info('Demo data is already there, so nothing was changed.');

            return;
        }

        $this->call(CategorySeeder::class);

        DB::transaction(function () use ($orders, $auctions, $bids, $shipments): void {
            $seller = $this->user('Demo Seller', 'seller@demo.test');
            $buyer = $this->user('Demo Buyer', 'buyer@demo.test');
            $second = $this->user('Second Buyer', 'buyer2@demo.test');
            $this->user('Demo Moderator', 'moderator@demo.test')->forceFill(['is_moderator' => true])->save();

            $seller->sellerProfile()->create(['location' => 'Mirpur, Dhaka', 'bio' => 'I sell household items we no longer need.']);

            $this->listing($seller, 'Walton Table Fan', 'home-appliances', 1200, 'Walton');
            $laptop = $this->listing($seller, 'Dell Latitude Laptop', 'computers-laptops', 28500, 'Dell', 'Small scratch on the lid.');
            $this->listing($seller, 'Wooden Study Table', 'furniture', 3500);
            $this->listing($seller, 'Class 10 Textbooks', 'books-stationery', 0);
            $this->listing($seller, 'Set of Four Mugs', 'others', 150);
            $this->listing($second, 'Cricket Bat', 'sports-fitness', 900, 'SG');
            $suspicious = $this->listing($second, 'Brand New Phone', 'mobile-phones-accessories', 500);

            // A live auction with two bids.
            $camera = $this->listing($seller, 'Canon Digital Camera', 'electronics', 15000, 'Canon');
            $auction = $auctions->create($camera, [
                'starting_price' => '5000', 'min_increment' => '100', 'starts_at' => now(), 'ends_at' => now()->addDays(7),
            ]);
            $bids->place($second, $auction, '5000');
            $bids->place($buyer, $auction, '5500');

            // A finished sale, delivered by the demo courier and reviewed by the buyer.
            $done = $this->sale($orders, $buyer, $this->listing($seller, 'Mountain Bicycle', 'sports-fitness', 7500));
            $this->ship($orders, $shipments, $done);
            foreach ([Shipment::STATUS_PICKED_UP, Shipment::STATUS_IN_TRANSIT, Shipment::STATUS_OUT_FOR_DELIVERY, Shipment::STATUS_DELIVERED] as $status) {
                $shipments->record($done->shipment()->firstOrFail(), $status, DeliveryEvent::SOURCE_COURIER);
            }
            $done->reviews()->create([
                'reviewer_id' => $buyer->id, 'reviewee_id' => $seller->id, 'rating' => 5, 'comment' => 'Exactly as described. Fast handover.',
            ]);

            // A sale that is on its way, and one waiting for the seller.
            $this->ship($orders, $shipments, $this->sale($orders, $buyer, $this->listing($seller, 'Office Chair', 'furniture', 4200)));
            $this->sale($orders, $second, $this->listing($seller, 'Rice Cooker', 'home-appliances', 1800));

            $buyer->watchlistItems()->create(['listing_id' => $laptop->id]);
            $buyer->watchlistItems()->create(['listing_id' => $camera->id]);

            ListingReport::create([
                'listing_id' => $suspicious->id, 'reporter_id' => $buyer->id, 'reason' => 'pricing',
                'details' => 'The price looks far too low for a new phone.', 'status' => ListingReport::STATUS_OPEN,
            ]);
        });

        $this->command?->info('Demo accounts: seller@demo.test, buyer@demo.test, buyer2@demo.test, moderator@demo.test');
        $this->command?->info('Password for all of them: '.self::PASSWORD);
    }

    private function user(string $name, string $email): User
    {
        return User::create(['name' => $name, 'email' => $email, 'password' => Hash::make(self::PASSWORD)]);
    }

    private function listing(User $seller, string $title, string $category, int $price, ?string $brand = null, ?string $defects = null): Listing
    {
        $listing = $seller->listings()->create([
            'category_id' => Category::where('slug', $category)->firstOrFail()->id,
            'title' => $title,
            'description' => "{$title} in good usable condition. Pre-owned and checked before listing.",
            'brand' => $brand,
            'price' => $price,
            'condition' => 'good',
            'visible_wear' => 'Light marks from normal use.',
            'defects' => $defects,
            'functionality' => 'fully_functional',
            'status' => Listing::STATUS_ACTIVE,
            'sale_type' => Listing::SALE_FIXED,
        ]);

        $this->addPicture($listing);

        return $listing;
    }

    private function sale(OrderService $orders, User $buyer, Listing $listing): Order
    {
        return $orders->confirm($orders->requestPurchase($buyer, $listing));
    }

    private function ship(OrderService $orders, ShipmentService $shipments, Order $order): void
    {
        $order->update([
            'delivery_name' => $order->buyer->name, 'delivery_phone' => '01812345678', 'delivery_address' => 'House 5, Road 3, Uttara, Dhaka',
        ]);
        $orders->advanceFulfilment($order, Order::STATUS_PREPARING);
        $orders->advanceFulfilment($order, Order::STATUS_READY);
        $shipments->request($order, CourierProvider::where('code', 'demo')->firstOrFail(), [
            'pickup_phone' => '01712345678', 'pickup_address' => 'Section 10, Mirpur, Dhaka',
        ]);
    }

    /**
     * Draw a simple labelled picture. Without PHP's GD extension the product just has no photo.
     */
    private function addPicture(Listing $listing): void
    {
        if (! function_exists('imagecreatetruecolor')) {
            return;
        }

        $colours = [[5, 150, 105], [13, 148, 136], [2, 132, 199], [180, 83, 9], [100, 116, 139]];
        [$red, $green, $blue] = $colours[$listing->id % count($colours)];

        // Built-in fonts are tiny, so the text is drawn small and then enlarged.
        $small = imagecreatetruecolor(200, 150);
        imagefill($small, 0, 0, imagecolorallocate($small, $red, $green, $blue));
        $white = imagecolorallocate($small, 255, 255, 255);
        $lines = explode("\n", wordwrap($listing->title, 18, "\n", true));
        foreach ($lines as $i => $line) {
            imagestring($small, 5, (int) ((200 - strlen($line) * 9) / 2), 65 - count($lines) * 9 + $i * 18, $line, $white);
        }
        imagestring($small, 2, 70, 125, 'Demo photo', $white);
        $large = imagescale($small, 800, 600);

        ob_start();
        imagepng($large);
        $path = "listings/{$listing->id}/demo.png";
        Storage::disk('public')->put($path, (string) ob_get_clean());

        $listing->images()->create(['image_path' => $path, 'sort_order' => 0]);
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('auctions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('listing_id')
                ->constrained('listings')
                ->restrictOnDelete();

            $table->decimal('starting_price', 12, 2);
            $table->decimal('min_increment', 12, 2);

            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->dateTime('closed_at')->nullable();

            $table->string('status', 30)->default('open');

            // Points to the best bid so far. The bids table is created after this one,
            // so this is a plain indexed ID that only BidService updates.
            $table->unsignedBigInteger('highest_bid_id')->nullable()->index();

            // The order created for the winner when the auction closes.
            $table->foreignId('order_id')
                ->nullable()
                ->unique()
                ->constrained('orders')
                ->restrictOnDelete();

            $table->timestamps();

            $table->index(['status', 'ends_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auctions');
    }
};

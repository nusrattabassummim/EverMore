<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipments', function (Blueprint $table) {
            $table->id();

            // One order can have only one shipment.
            $table->foreignId('order_id')
                ->unique()
                ->constrained('orders')
                ->restrictOnDelete();

            $table->foreignId('courier_provider_id')
                ->constrained('courier_providers')
                ->restrictOnDelete();

            $table->string('provider_reference', 100);
            $table->string('status', 30);
            $table->string('pickup_phone', 20);
            $table->string('pickup_address', 500);
            $table->timestamps();

            $table->unique(['courier_provider_id', 'provider_reference']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipments');
    }
};

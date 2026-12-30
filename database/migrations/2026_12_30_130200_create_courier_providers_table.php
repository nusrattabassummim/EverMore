<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('courier_providers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 50)->unique();
            $table->string('gateway', 30);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // The two couriers the application supports, so no extra seeding step is needed.
        DB::table('courier_providers')->insert([
            ['name' => 'Demo Courier', 'code' => 'demo', 'gateway' => 'simulated', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Other courier', 'code' => 'manual', 'gateway' => 'manual', 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('courier_providers');
    }
};

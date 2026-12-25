
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('listings', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('category_id')
                ->constrained('categories')
                ->restrictOnDelete();

            $table->string('title');
            $table->text('description');
            $table->string('brand')->nullable();

            $table->decimal('price', 12, 2);

            $table->string('condition', 30);
            $table->text('visible_wear')->nullable();
            $table->text('defects')->nullable();
            $table->text('maintenance_history')->nullable();
            $table->string('functionality', 50);

            $table->string('status', 30)->default('active');

            $table->timestamps();

            $table->index('status');
            $table->index('brand');
            $table->index('price');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('listings');
    }
};

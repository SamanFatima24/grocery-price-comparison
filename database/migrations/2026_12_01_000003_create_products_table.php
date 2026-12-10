<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('product_name');
            $table->string('brand', 100)->nullable();
            $table->string('unit', 50)->nullable();          // e.g. "1 kg", "500 ml", "12 pcs"
            $table->decimal('size_value', 12, 3)->nullable(); // normalised size in base units (g / ml / pcs)
            $table->string('size_unit', 10)->nullable();      // g | ml | pcs
            $table->string('match_key')->nullable()->index(); // normalised name used to match scraped items
            $table->string('image_url', 500)->nullable();
            $table->timestamps();

            $table->index('product_name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};

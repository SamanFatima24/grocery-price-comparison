<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->decimal('price', 10, 2);
            $table->boolean('availability')->default(true);

            // Where the price came from
            $table->string('source', 20)->default('manual'); // manual | scraper
            $table->string('source_name')->nullable();        // the name as it appears on the store's site
            $table->string('source_url', 500)->nullable();
            $table->string('external_id', 100)->nullable();   // the store's own product id / sku

            // updated_at = "Price Update Date" shown to customers
            $table->timestamps();

            $table->unique(['store_id', 'product_id']);
            $table->index(['store_id', 'external_id']);
            $table->index(['product_id', 'price']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_products');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('store_name');
            $table->string('slug')->unique();
            $table->string('address')->nullable();
            $table->string('contact', 50)->nullable();
            $table->string('website')->nullable();
            $table->string('logo_url')->nullable();
            $table->boolean('is_active')->default(true);

            // Web-scraping settings (null scraper = prices are entered manually by the owner)
            $table->string('scraper', 50)->nullable();
            $table->json('scraper_config')->nullable();
            $table->timestamp('last_scraped_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stores');
    }
};

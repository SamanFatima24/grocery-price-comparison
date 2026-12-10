<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scrape_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20)->default('running'); // running | success | partial | failed
            $table->unsignedInteger('items_found')->default(0);
            $table->unsignedInteger('products_created')->default(0);
            $table->unsignedInteger('prices_updated')->default(0);
            $table->unsignedInteger('prices_changed')->default(0);
            $table->unsignedInteger('marked_unavailable')->default(0);
            $table->text('log')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scrape_runs');
    }
};

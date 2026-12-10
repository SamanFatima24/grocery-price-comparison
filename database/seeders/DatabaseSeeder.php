<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            CategorySeeder::class,
            StoreSeeder::class,
            PriceSnapshotSeeder::class,   // real prices scraped earlier (database/data/price_snapshot.json)
            DemoStoreSeeder::class,       // a store-owner managed store with sample prices
        ]);
    }
}

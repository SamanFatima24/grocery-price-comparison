<?php

namespace App\Jobs;

use App\Models\Store;
use App\Services\ScrapeService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ScrapeStoreJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $timeout = 3600;

    public int $tries = 1;

    public function __construct(public Store $store) {}

    public function uniqueId(): string
    {
        return (string) $this->store->id;
    }

    public function handle(ScrapeService $service): void
    {
        $service->run($this->store);
    }
}

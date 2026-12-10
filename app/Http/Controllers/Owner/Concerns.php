<?php

namespace App\Http\Controllers\Owner;

use App\Models\Store;
use Illuminate\Http\Request;

trait Concerns
{
    protected function authorizeStore(Request $request, Store $store): void
    {
        abort_unless($store->owner_id === $request->user()->id, 403, 'This is not your store.');
    }
}

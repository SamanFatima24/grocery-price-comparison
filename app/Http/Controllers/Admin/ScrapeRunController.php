<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ScrapeRun;
use App\Models\Store;

class ScrapeRunController extends Controller
{
    public function index()
    {
        $runs = ScrapeRun::with('store')->latest()->paginate(20);
        $stores = Store::whereNotNull('scraper')->orderBy('store_name')->get();

        return view('admin.scrape-runs.index', compact('runs', 'stores'));
    }

    public function show(ScrapeRun $run)
    {
        return view('admin.scrape-runs.show', ['run' => $run->load('store')]);
    }
}

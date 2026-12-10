<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Owner;
use App\Http\Controllers\PriceReportController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ShoppingListController;
use App\Http\Controllers\ShoppingListItemController;
use App\Http\Controllers\StoreController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public pages
|--------------------------------------------------------------------------
*/
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/products', [ProductController::class, 'index'])->name('products.index');
Route::get('/products/{product}', [ProductController::class, 'show'])->name('products.show');
Route::get('/stores', [StoreController::class, 'index'])->name('stores.index');
Route::get('/stores/{store:slug}', [StoreController::class, 'show'])->name('stores.show');

/*
|--------------------------------------------------------------------------
| Authentication
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:10,1');
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:10,1');
});
Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

/*
|--------------------------------------------------------------------------
| Any logged-in user: profile, shopping lists, price reports
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'password'])->name('profile.password');

    Route::resource('lists', ShoppingListController::class)
        ->parameters(['lists' => 'list'])
        ->except(['create', 'edit']);
    Route::post('/lists/{list}/items', [ShoppingListItemController::class, 'store'])->name('lists.items.store');
    Route::post('/list-items', [ShoppingListItemController::class, 'quickAdd'])->name('list-items.quick-add');
    Route::patch('/list-items/{item}', [ShoppingListItemController::class, 'update'])->name('list-items.update');
    Route::delete('/list-items/{item}', [ShoppingListItemController::class, 'destroy'])->name('list-items.destroy');

    Route::get('/reports', [PriceReportController::class, 'index'])->name('reports.index');
    Route::post('/store-products/{storeProduct}/reports', [PriceReportController::class, 'store'])->name('reports.store');
});

/*
|--------------------------------------------------------------------------
| Store owner module
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:store_owner'])->prefix('owner')->name('owner.')->group(function () {
    Route::get('/', [Owner\DashboardController::class, 'index'])->name('dashboard');
    Route::get('/store/create', [Owner\StoreController::class, 'create'])->name('store.create');
    Route::post('/store', [Owner\StoreController::class, 'store'])->name('store.store');
    Route::get('/stores/{store}/edit', [Owner\StoreController::class, 'edit'])->name('store.edit');
    Route::put('/stores/{store}', [Owner\StoreController::class, 'update'])->name('store.update');

    Route::get('/stores/{store}/products', [Owner\StoreProductController::class, 'index'])->name('products.index');
    Route::get('/stores/{store}/products/create', [Owner\StoreProductController::class, 'create'])->name('products.create');
    Route::post('/stores/{store}/products', [Owner\StoreProductController::class, 'store'])->name('products.store');
    Route::get('/listings/{storeProduct}/edit', [Owner\StoreProductController::class, 'edit'])->name('products.edit');
    Route::put('/listings/{storeProduct}', [Owner\StoreProductController::class, 'update'])->name('products.update');
    Route::delete('/listings/{storeProduct}', [Owner\StoreProductController::class, 'destroy'])->name('products.destroy');
});

/*
|--------------------------------------------------------------------------
| Administrator module
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');

    Route::resource('users', Admin\UserController::class)->except(['show']);
    Route::resource('stores', Admin\StoreController::class)->except(['show']);
    Route::post('/stores/{store}/scrape', [Admin\StoreController::class, 'scrape'])->name('stores.scrape');
    Route::resource('categories', Admin\CategoryController::class)->except(['show']);
    Route::resource('products', Admin\ProductController::class)->except(['show']);
    Route::post('/products/{product}/merge', [Admin\ProductController::class, 'merge'])->name('products.merge');

    Route::get('/reports', [Admin\PriceReportController::class, 'index'])->name('reports.index');
    Route::patch('/reports/{report}', [Admin\PriceReportController::class, 'update'])->name('reports.update');

    Route::get('/scrape-runs', [Admin\ScrapeRunController::class, 'index'])->name('scrape-runs.index');
    Route::get('/scrape-runs/{run}', [Admin\ScrapeRunController::class, 'show'])->name('scrape-runs.show');
});

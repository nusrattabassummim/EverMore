<?php

use App\Http\Controllers\AuctionController;
use App\Http\Controllers\BidController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\ListingController;
use App\Http\Controllers\MarketplaceController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SellerListingController;
use Illuminate\Support\Facades\Route;

Route::get('/', [MarketplaceController::class, 'index'])->name('home');
Route::get('/catalog', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/categories/{category:slug}', [CatalogController::class, 'category'])->name('categories.show');
Route::get('/search', [SearchController::class, 'index'])->name('search.index');

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::get('/listings/{listing}', [ListingController::class, 'show'])->name('listings.show');
Route::get('/auctions/{auction}/status', [BidController::class, 'status'])->name('auctions.status');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/my-listings', [SellerListingController::class, 'index'])->name('seller.listings.index');
    Route::get('/my-listings/create', [SellerListingController::class, 'create'])->name('seller.listings.create');
    Route::post('/my-listings', [SellerListingController::class, 'store'])->name('seller.listings.store');
    Route::get('/my-listings/{listing}/edit', [SellerListingController::class, 'edit'])->name('seller.listings.edit');
    Route::put('/my-listings/{listing}', [SellerListingController::class, 'update'])->name('seller.listings.update');
    Route::patch('/my-listings/{listing}/toggle-status', [SellerListingController::class, 'toggleStatus'])->name('seller.listings.toggle-status');
    Route::delete('/my-listings/{listing}/images/{image}', [SellerListingController::class, 'destroyImage'])->name('seller.listings.images.destroy');

    Route::post('/listings/{listing}/orders', [OrderController::class, 'store'])->name('orders.store');
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::patch('/orders/{order}/confirm', [OrderController::class, 'confirm'])->name('orders.confirm');
    Route::patch('/orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');

    Route::get('/my-sales', [SaleController::class, 'index'])->name('sales.index');
    Route::get('/my-sales/{order}', [SaleController::class, 'show'])->name('sales.show');
    Route::patch('/my-sales/{order}/status', [SaleController::class, 'updateStatus'])->name('sales.update-status');
    Route::patch('/my-sales/{order}/cancel', [SaleController::class, 'cancel'])->name('sales.cancel');

    Route::get('/my-listings/{listing}/auction/create', [AuctionController::class, 'create'])->name('auctions.create');
    Route::post('/my-listings/{listing}/auction', [AuctionController::class, 'store'])->name('auctions.store');
    Route::get('/my-auctions/{auction}', [AuctionController::class, 'show'])->name('auctions.show');
    Route::put('/my-auctions/{auction}', [AuctionController::class, 'update'])->name('auctions.update');
    Route::patch('/my-auctions/{auction}/cancel', [AuctionController::class, 'cancel'])->name('auctions.cancel');
    Route::patch('/my-auctions/{auction}/release-winner', [AuctionController::class, 'releaseWinner'])->name('auctions.release-winner');

    Route::post('/auctions/{auction}/bids', [BidController::class, 'store'])->name('bids.store');
});

require __DIR__.'/auth.php';

<?php

use App\Http\Controllers\ListingController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SellerListingController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::get('/listings/{listing}', [ListingController::class, 'show'])->name('listings.show');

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
});

require __DIR__.'/auth.php';

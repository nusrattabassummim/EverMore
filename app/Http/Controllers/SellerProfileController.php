<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateSellerProfileRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SellerProfileController extends Controller
{
    /**
     * Public page about one seller. It never shows an email address or a buyer's name.
     */
    public function show(User $user): View
    {
        return view('sellers.show', [
            'seller' => $user->load('sellerProfile'),
            'listings' => $user->listings()
                ->active()
                ->with(['category', 'images', 'latestAuction.highestBid'])
                ->latest('id')
                ->paginate(9),
            'rating' => $user->sellerRating(),
            'reviewCount' => $user->reviewsReceived()->count(),
            'completedCount' => $user->sales()->completed()->count(),
            'recentSales' => $user->sales()->completed()->latest('handed_over_at')->latest('id')->limit(5)->get(),
        ]);
    }

    public function edit(Request $request): View
    {
        return view('sellers.edit', ['profile' => $request->user()->sellerProfile]);
    }

    public function update(UpdateSellerProfileRequest $request): RedirectResponse
    {
        $request->user()->sellerProfile()->updateOrCreate([], $request->validated());

        return redirect()
            ->route('sellers.show', $request->user())
            ->with('success', 'Your seller profile has been updated.');
    }
}

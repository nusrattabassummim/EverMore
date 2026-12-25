<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ListingController extends Controller
{
    /**
     * Display a minimal product detail page.
     * Active listings are public; inactive listings are only visible to their owner.
     */
    public function show(Listing $listing): View
    {
        Gate::authorize('view', $listing);

        $listing->load(['category', 'seller', 'images']);

        return view('listings.show', [
            'listing' => $listing,
        ]);
    }
}

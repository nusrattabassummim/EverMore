<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBulkListingRequest;
use App\Models\Category;
use App\Models\Listing;
use App\Models\ListingBatch;
use App\Services\BulkListingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class BulkListingController extends Controller
{
    public function __construct(private readonly BulkListingService $bulkListings)
    {
    }

    public function create(Request $request): View
    {
        return view('seller.bulk.create', [
            'categories' => Category::orderBy('name')->get(),
            'conditions' => Listing::CONDITIONS,
            'functionalityOptions' => Listing::FUNCTIONALITY_OPTIONS,
            'batches' => ListingBatch::where('user_id', $request->user()->id)->withCount('listings')->latest()->get(),
        ]);
    }

    public function store(StoreBulkListingRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $batch = $this->bulkListings->create($request->user(), $data['title'], $data['items'], (bool) $data['publish']);

        return redirect()->route('bulk.show', $batch)->with('success', count($data['items']).' items saved.');
    }

    public function show(ListingBatch $batch): View
    {
        Gate::authorize('manage', $batch);

        return view('seller.bulk.show', [
            'batch' => $batch->load(['listings.images', 'listings.latestAuction.highestBid']),
        ]);
    }

    public function visibility(Request $request, ListingBatch $batch): RedirectResponse
    {
        Gate::authorize('manage', $batch);

        $publish = (bool) $request->validate(['publish' => ['required', 'boolean']])['publish'];
        $count = $this->bulkListings->setVisibility($batch, $publish);

        return back()->with('success', $count.($publish ? ' items published.' : ' items hidden.'));
    }
}

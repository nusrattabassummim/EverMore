<?php

namespace App\Http\Controllers;

use App\Exceptions\ModerationException;
use App\Http\Requests\DecideReportRequest;
use App\Http\Requests\StoreListingReportRequest;
use App\Models\Listing;
use App\Models\ListingReport;
use App\Models\ModerationAction;
use App\Services\ModerationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ModerationController extends Controller
{
    public function __construct(private readonly ModerationService $moderation)
    {
    }

    /**
     * Report form for any signed-in user.
     */
    public function create(Listing $listing): View
    {
        Gate::authorize('report', $listing);

        return view('moderation.report', ['listing' => $listing, 'reasons' => ListingReport::REASONS]);
    }

    public function store(StoreListingReportRequest $request, Listing $listing): RedirectResponse
    {
        try {
            $this->moderation->report($request->user(), $listing, $request->validated());
        } catch (ModerationException $e) {
            return redirect()->route('listings.show', $listing)->with('error', $e->getMessage());
        }

        return redirect()
            ->route('listings.show', $listing)
            ->with('success', 'Thank you. A moderator will review your report.');
    }

    /**
     * Moderator dashboard. The route allows moderators only.
     */
    public function index(Request $request): View
    {
        $showClosed = $request->query('show') === 'closed';

        return view('moderation.index', [
            'showClosed' => $showClosed,
            'reports' => ListingReport::query()
                ->where('status', $showClosed ? '!=' : '=', ListingReport::STATUS_OPEN)
                ->with(['listing.seller', 'listing.latestAuction.highestBid', 'reporter'])
                ->orderBy('id', $showClosed ? 'desc' : 'asc')
                ->paginate(10)
                ->withQueryString(),
            'openCount' => ListingReport::where('status', ListingReport::STATUS_OPEN)->count(),
            'actions' => ModerationAction::with(['listing', 'moderator'])->latest('id')->limit(10)->get(),
            'decisions' => ModerationAction::DECISIONS,
        ]);
    }

    public function decide(DecideReportRequest $request, ListingReport $report): RedirectResponse
    {
        return $this->run(
            fn () => $this->moderation->decide($report, $request->user(), $request->validated('action'), $request->validated('note')),
            'The decision has been recorded.'
        );
    }

    public function restore(Request $request, Listing $listing): RedirectResponse
    {
        return $this->run(
            fn () => $this->moderation->restore($listing, $request->user()),
            'The listing was restored as inactive.'
        );
    }

    private function run(callable $action, string $success): RedirectResponse
    {
        try {
            $action();
        } catch (ModerationException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $success);
    }
}

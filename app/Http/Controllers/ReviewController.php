<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReviewRequest;
use App\Models\Order;
use App\Models\Review;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function __construct(private readonly NotificationService $notifications)
    {
    }

    /**
     * Public list of the feedback a user received.
     */
    public function index(User $user): View
    {
        return view('reviews.index', [
            'person' => $user,
            'reviews' => $user->reviewsReceived()->with(['order', 'reviewer'])->latest('id')->paginate(10),
        ]);
    }

    /**
     * Save feedback for a completed order. The other person is taken from the order, never from the form.
     */
    public function store(StoreReviewRequest $request, Order $order): RedirectResponse
    {
        $reviewerId = $request->user()->id;

        $review = DB::transaction(function () use ($request, $order, $reviewerId): Review {
            $review = Review::createOrFirst(
                ['order_id' => $order->id, 'reviewer_id' => $reviewerId],
                [
                    'reviewee_id' => $reviewerId === $order->buyer_id ? $order->seller_id : $order->buyer_id,
                    'rating' => $request->validated('rating'),
                    'comment' => $request->validated('comment'),
                ]
            );

            if ($review->wasRecentlyCreated) {
                $this->notifications->reviewReceived($order, $review);
            }

            return $review;
        });

        return $review->wasRecentlyCreated
            ? back()->with('success', 'Thank you. Your feedback has been saved.')
            : back()->with('error', 'You have already reviewed this order.');
    }
}

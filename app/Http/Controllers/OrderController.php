<?php

namespace App\Http\Controllers;

use App\Exceptions\OrderException;
use App\Models\Listing;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(private readonly OrderService $orderService)
    {
    }

    /**
     * Display the logged-in buyer's own orders.
     */
    public function index(Request $request): View
    {
        $orders = $request->user()
            ->purchases()
            ->with(['listing.images', 'seller'])
            ->latest()
            ->orderByDesc('id')
            ->paginate(10);

        return view('orders.index', [
            'orders' => $orders,
        ]);
    }

    /**
     * Create a purchase request. Any price sent by the browser is ignored.
     */
    public function store(Request $request, Listing $listing): RedirectResponse
    {
        try {
            $order = $this->orderService->requestPurchase($request->user(), $listing);
        } catch (OrderException $e) {
            return $this->backToListing($listing, $e->getMessage());
        }

        return redirect()
            ->route('orders.show', $order)
            ->with('success', 'Purchase request created. Check the details, then confirm your order.');
    }

    /**
     * Display one order. A pending order is the review page; later it is the confirmation page.
     */
    public function show(Order $order): View
    {
        Gate::authorize('view', $order);

        $order->load(['listing.images', 'seller']);

        return view('orders.show', [
            'order' => $order,
        ]);
    }

    public function confirm(Order $order): RedirectResponse
    {
        Gate::authorize('confirm', $order);

        try {
            $this->orderService->confirm($order);
        } catch (OrderException $e) {
            return redirect()->route('orders.show', $order)->with('error', $e->getMessage());
        }

        return redirect()
            ->route('orders.show', $order)
            ->with('success', 'Your order is confirmed. The seller can now prepare your item.');
    }

    public function cancel(Order $order): RedirectResponse
    {
        Gate::authorize('cancel', $order);

        try {
            $this->orderService->cancel($order);
        } catch (OrderException $e) {
            return redirect()->route('orders.show', $order)->with('error', $e->getMessage());
        }

        return redirect()
            ->route('orders.show', $order)
            ->with('success', 'Your order has been cancelled.');
    }

    /**
     * Return to the product page, or to My Orders when the product is now hidden.
     */
    private function backToListing(Listing $listing, string $message): RedirectResponse
    {
        $redirect = Gate::allows('view', $listing->refresh())
            ? redirect()->route('listings.show', $listing)
            : redirect()->route('orders.index');

        return $redirect->with('error', $message);
    }
}

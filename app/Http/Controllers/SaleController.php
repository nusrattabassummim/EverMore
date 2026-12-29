<?php

namespace App\Http\Controllers;

use App\Exceptions\OrderException;
use App\Http\Requests\UpdateFulfilmentRequest;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SaleController extends Controller
{
    public function __construct(private readonly OrderService $orderService)
    {
    }

    /**
     * Display the logged-in seller's confirmed sales.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $sales = $user->sales()
            ->with(['listing.images', 'buyer'])
            ->latest('confirmed_at')
            ->orderByDesc('id')
            ->paginate(10);

        return view('sales.index', [
            'sales' => $sales,
            'toPrepareCount' => $user->sales()->where('status', Order::STATUS_CONFIRMED)->count(),
            'inProgressCount' => $user->sales()->whereIn('status', [Order::STATUS_PREPARING, Order::STATUS_READY])->count(),
            'handedOverCount' => $user->sales()->where('status', Order::STATUS_HANDED_OVER)->count(),
            'salesTotal' => $user->sales()->where('status', '!=', Order::STATUS_CANCELLED)->sum('price'),
        ]);
    }

    /**
     * Display one confirmed sale with its fulfilment controls.
     */
    public function show(Order $order): View
    {
        Gate::authorize('viewSale', $order);

        $order->load(['listing.images', 'buyer']);

        return view('sales.show', [
            'order' => $order,
        ]);
    }

    /**
     * Move the order to its next fulfilment step.
     */
    public function updateStatus(UpdateFulfilmentRequest $request, Order $order): RedirectResponse
    {
        try {
            $order = $this->orderService->advanceFulfilment($order, $request->validated('status'));
        } catch (OrderException $e) {
            return redirect()->route('sales.show', $order)->with('error', $e->getMessage());
        }

        return redirect()
            ->route('sales.show', $order)
            ->with('success', "Order status updated to \"{$order->statusLabel()}\".");
    }

    /**
     * Cancel a confirmed sale before preparation starts.
     */
    public function cancel(Order $order): RedirectResponse
    {
        Gate::authorize('cancelSale', $order);

        try {
            $this->orderService->cancel($order, 'Cancelled by the seller.');
        } catch (OrderException $e) {
            return redirect()->route('sales.show', $order)->with('error', $e->getMessage());
        }

        return redirect()
            ->route('sales.show', $order)
            ->with('success', 'The sale was cancelled and the item was released.');
    }
}

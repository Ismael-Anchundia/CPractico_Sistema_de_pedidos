<?php

namespace App\Http\Controllers\Driver;

use App\Enums\OrderStatus;
use App\Exceptions\OrderTransitionNotAllowed;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateOrderStatusRequest;
use App\Models\Order;
use App\Services\OrderStatusService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAssigned', Order::class);

        $orders = $request->user()->assignedOrders()
            ->with(['customer', 'items'])
            ->whereIn('status', [OrderStatus::Listo, OrderStatus::EnCamino])
            ->orderBy('created_at')
            ->orderBy('id')
            ->paginate(15);

        return view('driver.orders.index', compact('orders'));
    }

    public function show(Request $request, int $order, OrderStatusService $orderStatusService): View
    {
        $order = $request->user()->assignedOrders()
            ->with(['customer', 'items', 'statusHistories.actor'])
            ->findOrFail($order);

        Gate::authorize('view', $order);

        return view('driver.orders.show', [
            'order' => $order,
            'transitions' => $orderStatusService->availableTransitions($request->user(), $order),
        ]);
    }

    public function updateStatus(UpdateOrderStatusRequest $request, Order $order, OrderStatusService $orderStatusService): RedirectResponse
    {
        try {
            $orderStatusService->transition(
                $order,
                $request->user(),
                OrderStatus::from($request->validated('status')),
                $request->validated('note'),
            );
        } catch (OrderTransitionNotAllowed $exception) {
            return back()->withErrors(['status' => $exception->getMessage()])->withInput();
        }

        if (OrderStatus::from($request->validated('status')) === OrderStatus::Entregado) {
            return to_route('driver.orders.index')->with('status', 'La entrega se marcó como completada.');
        }

        return to_route('driver.orders.show', $order)->with('status', 'El estado del pedido se actualizó.');
    }
}

<?php

namespace App\Http\Controllers\Staff;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Exceptions\OrderTransitionNotAllowed;
use App\Http\Controllers\Controller;
use App\Http\Requests\AssignOrderDriverRequest;
use App\Http\Requests\OrderQueueRequest;
use App\Http\Requests\UpdateOrderStatusRequest;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderStatusService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(OrderQueueRequest $request): View
    {
        $filters = $request->validated();
        $orders = Order::query()
            ->with(['customer', 'items'])
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->when($filters['date'] ?? null, fn ($query, string $date) => $query->whereDate('created_at', $date))
            ->orderBy('created_at')
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        return view('staff.orders.index', ['orders' => $orders, 'statuses' => OrderStatus::cases()]);
    }

    public function show(Request $request, Order $order, OrderStatusService $orderStatusService): View
    {
        Gate::authorize('view', $order);
        $order->load(['customer', 'items', 'driver', 'statusHistories.actor']);

        return view('staff.orders.show', [
            'order' => $order,
            'transitions' => $orderStatusService->availableTransitions($request->user(), $order),
            'drivers' => User::query()->where('role', UserRole::Repartidor->value)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function assignDriver(AssignOrderDriverRequest $request, Order $order, OrderStatusService $orderStatusService): RedirectResponse
    {
        try {
            $driver = User::query()->findOrFail((int) $request->validated('driver_id'));
            $orderStatusService->assignDriver($order, $request->user(), $driver);
        } catch (OrderTransitionNotAllowed $exception) {
            return back()->withErrors(['driver_id' => $exception->getMessage()])->withInput();
        }

        return to_route('staff.orders.show', $order)->with('status', 'El repartidor fue asignado al pedido.');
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

        return to_route('staff.orders.show', $order)->with('status', 'El estado del pedido se actualizó correctamente.');
    }
}

<?php

namespace App\Http\Controllers\Customer;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Exceptions\OrderTransitionNotAllowed;
use App\Http\Controllers\Controller;
use App\Http\Requests\CancelOrderRequest;
use App\Http\Requests\StoreOrderRequest;
use App\Models\Order;
use App\Services\CartService;
use App\Services\Money;
use App\Services\OrderStatusService;
use App\Services\PlaceOrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function checkout(Request $request, CartService $cartService): View|RedirectResponse
    {
        $lines = $cartService->lines();

        if ($lines->isEmpty()) {
            return to_route('customer.cart.index')->with('error', 'Tu carrito está vacío.');
        }

        if ($cartService->hasUnavailableProducts($lines)) {
            return to_route('customer.cart.index')->with('error', 'Retira los productos no disponibles antes de continuar.');
        }

        $subtotalCents = $cartService->subtotalCents($lines);
        $deliveryFee = (string) config('restaurante.delivery_fee', '1.50');

        return view('customer.orders.checkout', [
            'lines' => $lines,
            'subtotal' => Money::fromCents($subtotalCents),
            'deliveryFee' => $deliveryFee,
            'total' => Money::fromCents($subtotalCents + Money::toCents($deliveryFee)),
            'addresses' => $request->user()->addresses()->orderByDesc('is_default')->orderBy('label')->get(),
            'paymentMethods' => PaymentMethod::cases(),
            'idempotencyKey' => (string) Str::uuid(),
        ]);
    }

    public function store(StoreOrderRequest $request, PlaceOrderService $placeOrderService): RedirectResponse
    {
        $data = $request->validated();
        $order = $placeOrderService->place(
            $request->user(),
            (int) $data['address_id'],
            PaymentMethod::from($data['payment_method']),
            $data['notes'] ?? null,
            $data['idempotency_key'],
        );

        return to_route('customer.orders.show', $order)->with('status', 'Tu pedido fue registrado correctamente.');
    }

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Order::class);

        return view('customer.orders.index', [
            'orders' => $request->user()->orders()->with('items')->latest()->latest('id')->paginate(10),
        ]);
    }

    public function show(Request $request, int $order): View
    {
        $order = Order::query()
            ->with(['items', 'statusHistories.actor'])
            ->where('user_id', $request->user()->id)
            ->findOrFail($order);

        Gate::authorize('view', $order);

        return view('customer.orders.show', compact('order'));
    }

    public function cancel(CancelOrderRequest $request, Order $order, OrderStatusService $orderStatusService): RedirectResponse
    {
        try {
            $orderStatusService->transition($order, $request->user(), OrderStatus::Cancelado);
        } catch (OrderTransitionNotAllowed $exception) {
            return back()->withErrors(['status' => $exception->getMessage()]);
        }

        return to_route('customer.orders.show', $order)->with('status', 'El pedido fue cancelado.');
    }
}

<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PlaceOrderService
{
    public function __construct(private CartService $cartService) {}

    public function place(
        User $customer,
        int $addressId,
        PaymentMethod $paymentMethod,
        ?string $notes,
        string $idempotencyKey,
    ): Order {
        $existingOrder = Order::query()->where('idempotency_key', $idempotencyKey)->first();

        if ($existingOrder !== null) {
            return $this->resolveExistingOrder($existingOrder, $customer);
        }

        $quantities = $this->cartService->quantities();

        if ($quantities === []) {
            throw ValidationException::withMessages(['cart' => 'Agrega al menos un producto para realizar el pedido.']);
        }

        try {
            $order = DB::transaction(function () use ($customer, $addressId, $paymentMethod, $notes, $idempotencyKey, $quantities): Order {
                $address = $customer->addresses()->whereKey($addressId)->firstOrFail();
                $products = Product::query()
                    ->with('category')
                    ->whereKey(array_keys($quantities))
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                if ($products->count() !== count($quantities)) {
                    throw ValidationException::withMessages(['cart' => 'Uno de los productos ya no está disponible.']);
                }

                $subtotalCents = 0;
                $orderLines = [];

                foreach ($quantities as $productId => $quantity) {
                    $product = $products->get($productId);

                    if ($product === null || ! $product->is_active || ! $product->category->is_active) {
                        throw ValidationException::withMessages(['cart' => 'Uno de los productos ya no está disponible. Retíralo del carrito.']);
                    }

                    if ($quantity < 1 || $quantity > 20) {
                        throw ValidationException::withMessages(['cart' => 'Cada producto debe tener entre 1 y 20 unidades.']);
                    }

                    $stockDeducted = $product->stock !== null;

                    if ($stockDeducted && $product->stock < $quantity) {
                        throw ValidationException::withMessages([
                            'cart' => sprintf(
                                'Stock insuficiente para «%s»: quedan %d y solicitaste %d.',
                                $product->name,
                                $product->stock,
                                $quantity,
                            ),
                        ]);
                    }

                    if ($stockDeducted) {
                        $product->decrement('stock', $quantity);
                    }

                    $unitPriceCents = Money::toCents($product->price);
                    $lineTotalCents = $unitPriceCents * $quantity;
                    $subtotalCents += $lineTotalCents;
                    $orderLines[] = [
                        'product_id' => $product->id,
                        'product_name' => $product->name,
                        'unit_price' => Money::fromCents($unitPriceCents),
                        'quantity' => $quantity,
                        'line_total' => Money::fromCents($lineTotalCents),
                        'stock_deducted' => $stockDeducted,
                        'stock_restored' => false,
                    ];
                }

                $deliveryFeeCents = Money::toCents((string) config('restaurante.delivery_fee', '1.50'));
                $order = Order::create([
                    'public_code' => $this->newPublicCode(),
                    'user_id' => $customer->id,
                    'status' => OrderStatus::Pendiente,
                    'payment_method' => $paymentMethod,
                    'subtotal' => Money::fromCents($subtotalCents),
                    'delivery_fee' => Money::fromCents($deliveryFeeCents),
                    'total' => Money::fromCents($subtotalCents + $deliveryFeeCents),
                    'delivery_label' => $address->label,
                    'delivery_street' => $address->street,
                    'delivery_reference' => $address->reference,
                    'delivery_phone' => $address->phone,
                    'notes' => $notes,
                    'idempotency_key' => $idempotencyKey,
                ]);

                $order->items()->createMany($orderLines);
                $order->statusHistories()->create([
                    'from_status' => null,
                    'to_status' => OrderStatus::Pendiente,
                    'actor_id' => $customer->id,
                    'note' => 'Pedido creado por el cliente.',
                ]);

                return $order;
            }, attempts: 3);
        } catch (QueryException $exception) {
            $existingOrder = Order::query()->where('idempotency_key', $idempotencyKey)->first();

            if ($existingOrder === null) {
                throw $exception;
            }

            $order = $this->resolveExistingOrder($existingOrder, $customer);
        }

        if ($order->wasRecentlyCreated) {
            $this->cartService->clear();
        }

        return $order->load(['items', 'statusHistories']);
    }

    private function resolveExistingOrder(Order $order, User $customer): Order
    {
        if ($order->user_id !== $customer->id) {
            throw ValidationException::withMessages(['idempotency_key' => 'La clave de confirmación ya fue utilizada. Recarga la página e inténtalo de nuevo.']);
        }

        return $order->load(['items', 'statusHistories']);
    }

    private function newPublicCode(): string
    {
        do {
            $publicCode = 'DS-'.Str::upper(Str::random(6));
        } while (Order::query()->where('public_code', $publicCode)->exists());

        return $publicCode;
    }
}

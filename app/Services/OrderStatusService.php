<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Exceptions\OrderTransitionNotAllowed;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class OrderStatusService
{
    /** @return array<OrderStatus> */
    public function availableTransitions(User $actor, Order $order): array
    {
        return array_values(array_filter(
            OrderStatus::cases(),
            fn (OrderStatus $status): bool => $this->isAllowed($order->status, $status, $actor, $order)
                && ! ($order->status === OrderStatus::Listo && $status === OrderStatus::EnCamino && $order->driver_id === null),
        ));
    }

    public function transition(Order $order, User $actor, OrderStatus $newStatus, ?string $note = null): Order
    {
        return DB::transaction(function () use ($order, $actor, $newStatus, $note): Order {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);
            $cleanNote = filled($note) ? trim($note) : null;

            if ($lockedOrder->status === OrderStatus::Listo
                && $newStatus === OrderStatus::EnCamino
                && $lockedOrder->driver_id === null) {
                throw new OrderTransitionNotAllowed('Asigna un repartidor antes de marcar el pedido en camino.');
            }

            if (! $this->isAllowed($lockedOrder->status, $newStatus, $actor, $lockedOrder)) {
                throw new OrderTransitionNotAllowed('La transición solicitada no está permitida para este pedido.');
            }

            if (in_array($actor->role, [UserRole::Operador, UserRole::Administrador], true)
                && $this->requiresStaffNote($lockedOrder->status, $newStatus)
                && $cleanNote === null) {
                throw new OrderTransitionNotAllowed('Indica el motivo para rechazar o cancelar el pedido.');
            }

            if (in_array($newStatus, [OrderStatus::Rechazado, OrderStatus::Cancelado], true)) {
                $this->restoreStock($lockedOrder);
            }

            $previousStatus = $lockedOrder->status;
            $lockedOrder->update(['status' => $newStatus]);
            $lockedOrder->statusHistories()->create([
                'from_status' => $previousStatus,
                'to_status' => $newStatus,
                'actor_id' => $actor->id,
                'note' => $cleanNote,
            ]);

            return $lockedOrder->refresh();
        });
    }

    public function assignDriver(Order $order, User $actor, User $driver): Order
    {
        return DB::transaction(function () use ($order, $actor, $driver): Order {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);

            if (! in_array($actor->role, [UserRole::Operador, UserRole::Administrador], true)
                || $lockedOrder->status !== OrderStatus::Listo
                || $driver->role !== UserRole::Repartidor) {
                throw new OrderTransitionNotAllowed('Solo se puede asignar un repartidor válido a un pedido listo.');
            }

            $lockedOrder->update(['driver_id' => $driver->id]);

            return $lockedOrder->refresh();
        });
    }

    private function isAllowed(OrderStatus $from, OrderStatus $to, User $actor, Order $order): bool
    {
        if ($actor->role === UserRole::Cliente) {
            return $actor->id === $order->user_id
                && $from === OrderStatus::Pendiente
                && $to === OrderStatus::Cancelado;
        }

        if (in_array($actor->role, [UserRole::Operador, UserRole::Administrador], true)) {
            return match ($from) {
                OrderStatus::Pendiente => in_array($to, [OrderStatus::Confirmado, OrderStatus::Rechazado], true),
                OrderStatus::Confirmado => in_array($to, [OrderStatus::EnPreparacion, OrderStatus::Cancelado], true),
                OrderStatus::EnPreparacion => in_array($to, [OrderStatus::Listo, OrderStatus::Cancelado], true),
                OrderStatus::Listo => $to === OrderStatus::EnCamino,
                OrderStatus::EnCamino => $to === OrderStatus::Entregado,
                OrderStatus::Entregado, OrderStatus::Rechazado, OrderStatus::Cancelado => false,
            };
        }

        return $actor->role === UserRole::Repartidor
            && $order->driver_id === $actor->id
            && (($from === OrderStatus::Listo && $to === OrderStatus::EnCamino)
                || ($from === OrderStatus::EnCamino && $to === OrderStatus::Entregado));
    }

    private function requiresStaffNote(OrderStatus $from, OrderStatus $to): bool
    {
        return $to === OrderStatus::Rechazado
            || ($to === OrderStatus::Cancelado && in_array($from, [OrderStatus::Confirmado, OrderStatus::EnPreparacion], true));
    }

    private function restoreStock(Order $order): void
    {
        $orderItems = $order->items()
            ->where('stock_deducted', true)
            ->where('stock_restored', false)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $productIds = $orderItems->pluck('product_id')->filter()->unique()->sort()->values();
        $products = $productIds->isEmpty()
            ? collect()
            : Product::query()->whereKey($productIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');

        foreach ($orderItems as $orderItem) {
            $product = $products->get($orderItem->product_id);

            if ($product !== null && $product->stock !== null) {
                $product->increment('stock', $orderItem->quantity);
            }

            $orderItem->update(['stock_restored' => true]);
        }
    }
}

<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class CartService
{
    private const SESSION_KEY = 'cart';

    /**
     * @return array<int, int>
     */
    public function quantities(): array
    {
        $storedCart = session()->get(self::SESSION_KEY, []);

        if (! is_array($storedCart)) {
            return [];
        }

        $quantities = [];
        foreach ($storedCart as $productId => $quantity) {
            if (filter_var($productId, FILTER_VALIDATE_INT) === false || (int) $productId < 1) {
                continue;
            }

            if (filter_var($quantity, FILTER_VALIDATE_INT) === false || (int) $quantity < 1 || (int) $quantity > 20) {
                continue;
            }

            $quantities[(int) $productId] = (int) $quantity;
        }

        return $quantities;
    }

    public function add(int $productId, int $quantity): void
    {
        $cart = $this->quantities();
        $updatedQuantity = ($cart[$productId] ?? 0) + $quantity;

        if ($updatedQuantity > 20) {
            throw ValidationException::withMessages([
                'quantity' => 'Cada producto puede llevar hasta 20 unidades por pedido.',
            ]);
        }

        $cart[$productId] = $updatedQuantity;
        session()->put(self::SESSION_KEY, $cart);
    }

    public function setQuantity(int $productId, int $quantity): void
    {
        $cart = $this->quantities();

        if (! array_key_exists($productId, $cart)) {
            abort(404);
        }

        if ($quantity < 1 || $quantity > 20) {
            throw ValidationException::withMessages([
                'quantity' => 'La cantidad debe estar entre 1 y 20.',
            ]);
        }

        $cart[$productId] = $quantity;
        session()->put(self::SESSION_KEY, $cart);
    }

    public function remove(int $productId): void
    {
        $cart = $this->quantities();
        unset($cart[$productId]);
        session()->put(self::SESSION_KEY, $cart);
    }

    public function clear(): void
    {
        session()->forget(self::SESSION_KEY);
    }

    /**
     * @return Collection<int, array{product_id: int, product: ?Product, quantity: int, available: bool, line_total: string}>
     */
    public function lines(): Collection
    {
        $quantities = $this->quantities();

        if ($quantities === []) {
            return collect();
        }

        $products = Product::query()
            ->with('category')
            ->whereKey(array_keys($quantities))
            ->get()
            ->keyBy('id');

        return collect($quantities)->map(function (int $quantity, int $productId) use ($products): array {
            $product = $products->get($productId);
            $isAvailable = $product !== null && $product->is_active && $product->category->is_active;
            $lineTotal = $isAvailable
                ? Money::fromCents(Money::toCents($product->price) * $quantity)
                : '0.00';

            return [
                'product_id' => $productId,
                'product' => $product,
                'quantity' => $quantity,
                'available' => $isAvailable,
                'line_total' => $lineTotal,
            ];
        })->values();
    }

    public function subtotalCents(?Collection $lines = null): int
    {
        return ($lines ?? $this->lines())
            ->where('available', true)
            ->sum(fn (array $line): int => Money::toCents($line['line_total']));
    }

    public function hasUnavailableProducts(?Collection $lines = null): bool
    {
        return ($lines ?? $this->lines())->contains(fn (array $line): bool => ! $line['available']);
    }
}

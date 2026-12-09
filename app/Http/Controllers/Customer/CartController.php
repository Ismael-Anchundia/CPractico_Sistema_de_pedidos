<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\AddCartItemRequest;
use App\Http\Requests\UpdateCartItemRequest;
use App\Models\Product;
use App\Services\CartService;
use App\Services\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CartController extends Controller
{
    public function index(CartService $cartService): View
    {
        $lines = $cartService->lines();

        return view('customer.cart.index', [
            'lines' => $lines,
            'subtotal' => Money::fromCents($cartService->subtotalCents($lines)),
            'hasUnavailableProducts' => $cartService->hasUnavailableProducts($lines),
        ]);
    }

    public function store(AddCartItemRequest $request, CartService $cartService): RedirectResponse
    {
        $data = $request->validated();
        $product = Product::query()
            ->where('is_active', true)
            ->whereHas('category', fn ($query) => $query->where('is_active', true))
            ->findOrFail($data['product_id']);

        $cartService->add($product->id, (int) $data['quantity']);

        return to_route('customer.cart.index')->with('status', 'Producto agregado al carrito.');
    }

    public function update(UpdateCartItemRequest $request, int $productId, CartService $cartService): RedirectResponse
    {
        $cartService->setQuantity($productId, (int) $request->validated('quantity'));

        return to_route('customer.cart.index')->with('status', 'Cantidad actualizada.');
    }

    public function destroy(int $productId, CartService $cartService): RedirectResponse
    {
        $cartService->remove($productId);

        return to_route('customer.cart.index')->with('status', 'Producto retirado del carrito.');
    }

    public function clear(CartService $cartService): RedirectResponse
    {
        $cartService->clear();

        return to_route('customer.cart.index')->with('status', 'Carrito vacío.');
    }
}

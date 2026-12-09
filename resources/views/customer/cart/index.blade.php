<x-app-layout>
    <x-slot name="header"><div><p class="ds-eyebrow">Tu selección</p><h1 class="mt-2 text-2xl font-extrabold text-stone-950">Tu carrito</h1></div></x-slot>
    <main class="py-8"><div class="mx-auto max-w-6xl space-y-5 px-4 sm:px-6 lg:px-8">
        @include('admin.partials.flash')
        @if ($lines->isEmpty())
            <div class="ds-empty-state"><span class="text-5xl" aria-hidden="true">🛒</span><p>Tu carrito está vacío por ahora.</p><a href="{{ route('menu.index') }}" class="ds-button ds-button-primary">Elegir algo rico</a></div>
        @else
            @if ($hasUnavailableProducts)<div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">Algunos productos dejaron de estar disponibles. Retíralos para continuar.</div>@endif
            <div class="grid gap-6 lg:grid-cols-[1fr_20rem]">
                <section class="space-y-4" aria-label="Productos en el carrito">
                    @foreach ($lines as $line)
                        <article class="ds-panel-card flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between">
                            <div class="min-w-0"><h2 class="font-bold text-stone-950">{{ $line['product']?->name ?? 'Producto no disponible' }}</h2>
                                @if ($line['product'])<p class="mt-1 text-sm text-stone-600">{{ $line['product']->category->name }} · ${{ $line['product']->price }} c/u</p>@endif
                                @unless ($line['available'])<p class="mt-1 text-sm font-semibold text-red-700">No disponible</p>@endunless
                            </div>
                            <div class="flex items-center gap-3">
                                @if ($line['available'])<form method="POST" action="{{ route('customer.cart.items.update', $line['product_id']) }}" class="flex items-center gap-2">@csrf @method('PATCH')<label class="sr-only" for="cantidad-{{ $line['product_id'] }}">Cantidad</label><input id="cantidad-{{ $line['product_id'] }}" name="quantity" type="number" min="1" max="20" value="{{ $line['quantity'] }}" class="ds-field w-20"><button class="ds-button ds-button-small">Actualizar</button></form>@else<p class="text-sm text-stone-600">Cantidad: {{ $line['quantity'] }}</p>@endif
                                <p class="font-bold text-stone-900">${{ $line['line_total'] }}</p>
                                <form method="POST" action="{{ route('customer.cart.items.destroy', $line['product_id']) }}">@csrf @method('DELETE')<button class="text-sm font-semibold text-red-700 underline">Quitar</button></form>
                            </div>
                        </article>
                    @endforeach
                    <form method="POST" action="{{ route('customer.cart.clear') }}">@csrf @method('DELETE')<button class="text-sm font-semibold text-stone-600 underline">Vaciar carrito</button></form>
                </section>
                <aside class="ds-panel-card h-fit p-5"><h2 class="text-lg font-bold text-stone-950">Resumen</h2><div class="mt-4 flex justify-between text-sm text-stone-700"><span>Subtotal estimado</span><span>${{ $subtotal }}</span></div><p class="mt-3 text-xs leading-5 text-stone-500">El costo de envío y el total final se confirmarán en el siguiente paso.</p>
                    @if (! $hasUnavailableProducts)<a href="{{ route('customer.orders.checkout') }}" class="ds-button ds-button-primary mt-5 w-full">Continuar al pedido</a>@endif
                    <a href="{{ route('menu.index') }}" class="ds-button ds-button-outline mt-3 w-full">Seguir explorando</a>
                </aside>
            </div>
        @endif
    </div></main>
</x-app-layout>

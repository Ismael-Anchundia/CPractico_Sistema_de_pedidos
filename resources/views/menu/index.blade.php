<x-site-layout>
    <x-slot name="header">
        <div><p class="ds-eyebrow">Recién preparado</p><h1 class="mt-2 text-3xl font-extrabold text-stone-950">Nuestro menú</h1><p class="mt-2 text-stone-600">Encuentra algo rico para disfrutar hoy.</p></div>
    </x-slot>

    <main class="py-10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <form method="GET" action="{{ route('menu.index') }}" class="mb-8 flex flex-col gap-3 sm:flex-row">
                <label for="buscar" class="sr-only">Buscar productos</label>
                <input id="buscar" name="buscar" value="{{ $search }}" type="search" placeholder="Buscar en el menú" class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                <button class="ds-button ds-button-primary">Buscar</button>
            </form>

            @if ($products->isEmpty())
                <p class="rounded-lg bg-white p-6 text-gray-600">No encontramos productos disponibles.</p>
            @else
                @foreach ($products->getCollection()->groupBy(fn ($product) => $product->category->name) as $categoryName => $categoryProducts)
                    <section class="mb-10" aria-labelledby="categoria-{{ $loop->index }}">
                        <h2 id="categoria-{{ $loop->index }}" class="mb-4 text-2xl font-bold text-gray-900">{{ $categoryName }}</h2>
                        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach ($categoryProducts as $product)
                                <article class="ds-product-card">
                                    @if ($imageUrl = $product->imageUrl())
                                        <img src="{{ $imageUrl }}" alt="{{ $product->name }}" class="h-48 w-full {{ str_ends_with($product->image_path, 'Botella_agua.png') ? 'bg-sky-50 object-contain p-5' : 'object-cover' }}">
                                    @else
                                        <div class="ds-image-placeholder" role="img" aria-label="{{ $product->name }}: imagen próximamente"><span aria-hidden="true">🍽️</span><span>Preparado para ti</span></div>
                                    @endif
                                    <div class="flex flex-1 flex-col gap-3 p-5">
                                        <h3 class="text-lg font-semibold text-gray-900">{{ $product->name }}</h3>
                                        @if ($product->description)
                                            <p class="text-sm text-gray-600">{{ $product->description }}</p>
                                        @endif
                                        <div class="mt-auto flex items-center justify-between gap-3 pt-2"><p class="text-lg font-extrabold text-stone-950">${{ $product->price }}</p>
                                            @auth
                                                @if (auth()->user()->role->value === 'cliente')
                                                    <form method="POST" action="{{ route('customer.cart.items.store') }}" class="flex items-center gap-2">@csrf<input type="hidden" name="product_id" value="{{ $product->id }}"><input type="hidden" name="quantity" value="1"><button class="ds-button ds-button-small" type="submit">Agregar</button></form>
                                                @endif
                                            @else
                                                <a class="ds-button ds-button-small" href="{{ route('login') }}">Inicia sesión para pedir</a>
                                            @endauth
                                        </div>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </section>
                @endforeach
                <div class="mt-8">{{ $products->links() }}</div>
            @endif
        </div>
    </main>
</x-site-layout>

<x-site-layout>
    <section class="ds-hero">
        <div class="mx-auto grid max-w-7xl items-center gap-10 px-4 py-16 sm:px-6 sm:py-24 lg:grid-cols-[1.1fr_0.9fr] lg:px-8">
            <div class="relative z-10">
                <p class="mb-5 inline-flex items-center gap-2 rounded-full border border-orange-200 bg-white/70 px-4 py-2 text-sm font-semibold text-orange-900">✦ Recién hecho, cerca de ti</p>
                <h1 class="max-w-2xl text-5xl font-extrabold leading-[1.05] tracking-tight text-stone-950 sm:text-6xl">Tu antojo favorito, <span class="text-orange-700">a un pedido</span> de distancia.</h1>
                <p class="mt-6 max-w-xl text-lg leading-8 text-stone-700">Sabores preparados con cariño y entregados hasta tu puerta. Elige algo rico y disfruta el momento.</p>
                <a href="{{ route('menu.index') }}" class="ds-button ds-button-primary mt-8">Ver menú <span aria-hidden="true">→</span></a>
                <div class="mt-10 flex flex-wrap gap-6 text-sm font-medium text-stone-700"><span>Ingredientes frescos</span><span>Hecho al momento</span><span>Sabor de casa</span></div>
            </div>
            <div class="relative mx-auto grid w-full max-w-lg grid-cols-2 gap-4" aria-label="Sabores para compartir">
                <div class="ds-food-art col-span-2 flex min-h-64 items-center justify-center rounded-[2rem] bg-gradient-to-br from-orange-300 via-amber-200 to-yellow-100 text-8xl shadow-xl shadow-orange-900/10 sm:min-h-72" role="img" aria-label="Ilustración de un plato recién preparado">🍲</div>
                <div class="-mt-8 ml-3 rounded-3xl border border-orange-100 bg-white p-4 shadow-lg"><span class="text-4xl" aria-hidden="true">🥗</span><p class="mt-2 text-sm font-bold text-stone-800">Fresco y delicioso</p></div>
                <div class="mt-1 mr-3 rounded-3xl bg-orange-700 p-4 text-white shadow-lg"><span class="text-4xl" aria-hidden="true">🛵</span><p class="mt-2 text-sm font-bold">Hasta tu puerta</p></div>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8" aria-labelledby="categorias-destacadas">
        <div class="mb-8 flex flex-wrap items-end justify-between gap-4"><div><p class="ds-eyebrow">Encuentra tu favorito</p><h2 id="categorias-destacadas" class="mt-2 text-3xl font-extrabold tracking-tight text-stone-950">¿Qué se te antoja?</h2></div><a class="ds-text-link" href="{{ route('menu.index') }}">Ver todas las opciones →</a></div>
        @if ($categories->isNotEmpty())
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($categories as $category)
                    <a href="{{ route('menu.index') }}" class="ds-category-card group">
                        <span class="grid size-12 place-items-center rounded-2xl bg-orange-100 text-2xl" aria-hidden="true">{{ ['🍽️', '🍛', '🥤', '🍰'][$loop->index % 4] }}</span>
                        <h3 class="mt-5 text-lg font-bold text-stone-900 group-hover:text-orange-800">{{ $category->name }}</h3>
                        <p class="mt-1 text-sm text-stone-600">{{ $category->products_count }} {{ $category->products_count === 1 ? 'opción' : 'opciones' }} para disfrutar</p>
                    </a>
                @endforeach
            </div>
        @else
            <div class="ds-empty-state"><p>Pronto encontrarás aquí nuestras categorías favoritas.</p><a class="ds-text-link" href="{{ route('menu.index') }}">Explorar menú</a></div>
        @endif
    </section>

    <section class="bg-orange-50/80 py-16" aria-labelledby="favoritos">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="mb-8 flex flex-wrap items-end justify-between gap-4"><div><p class="ds-eyebrow">Para empezar</p><h2 id="favoritos" class="mt-2 text-3xl font-extrabold tracking-tight text-stone-950">Recomendados de la casa</h2></div><a class="ds-text-link" href="{{ route('menu.index') }}">Explorar menú →</a></div>
            @if ($featuredProducts->isNotEmpty())
                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($featuredProducts as $product)
                        <article class="ds-product-card">
                            @if ($imageUrl = $product->imageUrl())
                                <img src="{{ $imageUrl }}" alt="{{ $product->name }}" class="h-52 w-full {{ str_ends_with($product->image_path, 'Botella_agua.png') ? 'bg-sky-50 object-contain p-5' : 'object-cover' }}">
                            @else
                                <div class="ds-image-placeholder" role="img" aria-label="{{ $product->name }}: imagen próximamente"><span aria-hidden="true">🍽️</span><span>Preparado para ti</span></div>
                            @endif
                            <div class="flex flex-1 flex-col p-5"><p class="text-sm font-semibold text-orange-800">{{ $product->category->name }}</p><h3 class="mt-1 text-xl font-bold text-stone-950">{{ $product->name }}</h3><p class="mt-2 line-clamp-2 text-sm leading-6 text-stone-600">{{ $product->description ?: 'Una opción deliciosa preparada al momento.' }}</p><div class="mt-auto flex items-center justify-between gap-3 pt-5"><span class="text-xl font-extrabold text-stone-950">${{ $product->price }}</span><a class="ds-button ds-button-small" href="{{ route('menu.index', ['buscar' => $product->name]) }}">Ver en menú</a></div></div>
                        </article>
                    @endforeach
                </div>
            @else
                <div class="ds-empty-state"><p>Estamos preparando el menú para ti.</p><a class="ds-button ds-button-primary mt-4" href="{{ route('menu.index') }}">Ver menú</a></div>
            @endif
        </div>
    </section>
</x-site-layout>

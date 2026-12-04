<x-app-layout>
    <x-slot name="header"><h1 class="text-xl font-semibold text-gray-800">Administrar productos</h1></x-slot>
    <main class="py-8"><div class="mx-auto max-w-7xl space-y-4 px-4 sm:px-6 lg:px-8">
        @include('admin.partials.flash')
        <a class="inline-flex rounded-md bg-indigo-600 px-4 py-2 text-white" href="{{ route('admin.products.create') }}">Nuevo producto</a>
        <div class="overflow-x-auto rounded-lg bg-white shadow"><table class="w-full text-left text-sm"><thead class="bg-gray-50"><tr><th class="p-3">Producto</th><th class="p-3">Categoría</th><th class="p-3">Precio</th><th class="p-3">Stock</th><th class="p-3">Estado</th><th class="p-3">Acciones</th></tr></thead><tbody>
            @forelse ($products as $product)
                <tr class="border-t"><td class="p-3">{{ $product->name }}</td><td class="p-3">{{ $product->category->name }}</td><td class="p-3">${{ $product->price }}</td><td class="p-3">{{ $product->stock ?? 'Sin control' }}</td><td class="p-3">{{ $product->is_active ? 'Activo' : 'Inactivo' }}</td><td class="p-3"><a class="text-indigo-700 underline" href="{{ route('admin.products.edit', $product) }}">Editar / {{ $product->is_active ? 'desactivar' : 'activar' }}</a></td></tr>
            @empty <tr><td class="p-4 text-gray-600" colspan="6">Aún no hay productos.</td></tr> @endforelse
        </tbody></table></div>
        {{ $products->links() }}
    </div></main>
</x-app-layout>

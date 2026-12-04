<x-app-layout>
    <x-slot name="header"><h1 class="text-xl font-semibold text-gray-800">Administrar categorías</h1></x-slot>
    <main class="py-8"><div class="mx-auto max-w-7xl space-y-4 px-4 sm:px-6 lg:px-8">
        @include('admin.partials.flash')
        <a class="inline-flex rounded-md bg-indigo-600 px-4 py-2 text-white" href="{{ route('admin.categories.create') }}">Nueva categoría</a>
        <div class="overflow-x-auto rounded-lg bg-white shadow"><table class="w-full text-left text-sm"><thead class="bg-gray-50"><tr><th class="p-3">Nombre</th><th class="p-3">Slug</th><th class="p-3">Orden</th><th class="p-3">Estado</th><th class="p-3">Productos</th><th class="p-3">Acciones</th></tr></thead><tbody>
            @forelse ($categories as $category)
                <tr class="border-t"><td class="p-3">{{ $category->name }}</td><td class="p-3">{{ $category->slug }}</td><td class="p-3">{{ $category->sort_order }}</td><td class="p-3">{{ $category->is_active ? 'Activa' : 'Inactiva' }}</td><td class="p-3">{{ $category->products_count }}</td><td class="flex flex-wrap gap-2 p-3"><a class="text-indigo-700 underline" href="{{ route('admin.categories.edit', $category) }}">Editar</a>
                    @if ($category->products_count === 0)<form method="POST" action="{{ route('admin.categories.destroy', $category) }}" onsubmit="return confirm('¿Eliminar esta categoría?')">@csrf @method('DELETE')<button class="text-red-700 underline">Eliminar</button></form>@endif
                </td></tr>
            @empty <tr><td class="p-4 text-gray-600" colspan="6">Aún no hay categorías.</td></tr> @endforelse
        </tbody></table></div>
        {{ $categories->links() }}
    </div></main>
</x-app-layout>

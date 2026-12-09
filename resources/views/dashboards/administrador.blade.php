<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Panel de administración</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="ds-panel-card overflow-hidden">
                <div class="space-y-4 p-6 text-stone-800">
                    <p class="text-lg font-semibold">¡Hola, {{ auth()->user()->name }}!</p><p class="text-stone-600">Administra el menú de DomiSabor desde este panel.</p>
                    <div class="flex flex-wrap gap-3">
                        <a href="{{ route('admin.categories.index') }}" class="ds-button ds-button-primary">Administrar categorías</a>
                        <a href="{{ route('admin.products.index') }}" class="ds-button ds-button-primary">Administrar productos</a>
                        <a href="{{ route('staff.orders.index') }}" class="ds-button ds-button-primary">Gestionar pedidos</a>
                        <a href="{{ route('menu.index') }}" class="ds-button ds-button-outline">Ver menú público</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

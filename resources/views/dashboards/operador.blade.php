<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Panel de cocina</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="ds-panel-card overflow-hidden">
                <div class="space-y-4 p-6 text-stone-800"><p class="text-lg font-semibold">¡Hola, {{ auth()->user()->name }}!</p><p class="text-stone-600">Organiza la cocina y actualiza el avance de cada pedido.</p><a href="{{ route('staff.orders.index') }}" class="ds-button ds-button-primary">Abrir cola de pedidos</a></div>
            </div>
        </div>
    </div>
</x-app-layout>

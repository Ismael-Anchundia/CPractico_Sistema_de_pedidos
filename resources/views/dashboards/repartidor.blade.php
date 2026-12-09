<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Panel del repartidor</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="ds-panel-card space-y-4 overflow-hidden p-6 text-stone-800"><p class="text-lg font-semibold">¡Hola, {{ auth()->user()->name }}!</p><p class="text-stone-600">Consulta tus entregas y actualiza su avance.</p><a href="{{ route('driver.orders.index') }}" class="ds-button ds-button-primary">Ver mis entregas</a></div>
        </div>
    </div>
</x-app-layout>

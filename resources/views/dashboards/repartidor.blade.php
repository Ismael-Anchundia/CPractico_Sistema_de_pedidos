<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Panel del repartidor</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="ds-panel-card overflow-hidden">
                <div class="p-6 text-stone-800"><p class="text-lg font-semibold">¡Hola, {{ auth()->user()->name }}!</p><p class="mt-2 text-stone-600">Aquí aparecerán las entregas que te asignen.</p></div>
            </div>
        </div>
    </div>
</x-app-layout>

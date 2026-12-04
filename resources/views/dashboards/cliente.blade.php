<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Panel del cliente</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="ds-panel-card overflow-hidden">
                <div class="p-6 text-stone-800"><p class="text-lg font-semibold">¡Hola, {{ auth()->user()->name }}!</p><p class="mt-2 text-stone-600">Muy pronto podrás crear y seguir tus pedidos desde aquí.</p><a href="{{ route('menu.index') }}" class="ds-button ds-button-primary mt-5">Explorar el menú →</a></div>
            </div>
        </div>
    </div>
</x-app-layout>

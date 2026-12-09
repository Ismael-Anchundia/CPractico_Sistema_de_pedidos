<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Panel del cliente</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="ds-panel-card overflow-hidden">
                <div class="p-6 text-stone-800"><p class="text-lg font-semibold">¡Hola, {{ auth()->user()->name }}!</p><p class="mt-2 text-stone-600">Explora el menú, administra tus direcciones y revisa tus pedidos desde aquí.</p><div class="mt-5 flex flex-wrap gap-3"><a href="{{ route('menu.index') }}" class="ds-button ds-button-primary">Explorar el menú →</a><a href="{{ route('customer.cart.index') }}" class="ds-button ds-button-outline">Ver carrito</a><a href="{{ route('customer.addresses.index') }}" class="ds-button ds-button-outline">Mis direcciones</a><a href="{{ route('customer.orders.index') }}" class="ds-button ds-button-outline">Mis pedidos</a></div></div>
            </div>
        </div>
    </div>
</x-app-layout>

<x-app-layout>
    <x-slot name="header"><div><p class="ds-eyebrow">DomiSabor</p><h1 class="mt-2 text-2xl font-extrabold text-stone-950">Panel de administración</h1></div></x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="ds-panel-card overflow-hidden">
                <div class="space-y-6 p-6 text-stone-800">
                    <div><p class="text-lg font-semibold">¡Hola, {{ auth()->user()->name }}!</p><p class="mt-2 text-stone-600">Administra el menú y revisa la actividad del restaurante.</p></div>
                    <section><h2 class="text-lg font-bold text-stone-950">Pedidos por estado</h2><div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">@foreach ($orderStatuses as $status)<article class="rounded-xl border border-orange-100 bg-white p-4"><p class="text-sm font-semibold text-stone-600">{{ $status->label() }}</p><p class="mt-2 text-2xl font-extrabold text-orange-800">{{ $ordersByStatus->get($status->value, 0) }}</p></article>@endforeach</div></section>
                    <section class="rounded-2xl bg-orange-50 p-5"><p class="text-sm font-semibold text-stone-600">Ventas de hoy · solo pedidos entregados</p><p class="mt-1 text-3xl font-extrabold text-orange-800">${{ $todaySales }}</p></section>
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

<x-app-layout>
    <x-slot name="header"><div><p class="ds-eyebrow">Tus compras</p><h1 class="mt-2 text-2xl font-extrabold text-stone-950">Mis pedidos</h1></div></x-slot>
    <main class="py-8"><div class="mx-auto max-w-5xl space-y-4 px-4 sm:px-6 lg:px-8">
        @if (session('status'))<div class="rounded-xl border border-green-200 bg-green-50 p-4 text-green-800">{{ session('status') }}</div>@endif
        @if ($orders->isEmpty())<div class="ds-empty-state"><span class="text-5xl" aria-hidden="true">🍲</span><p>Aún no tienes pedidos.</p><a href="{{ route('menu.index') }}" class="ds-button ds-button-primary">Explorar el menú</a></div>@else
            @foreach ($orders as $order)
                <a href="{{ route('customer.orders.show', $order) }}" class="ds-panel-card flex flex-wrap items-center justify-between gap-4 p-5 transition hover:-translate-y-0.5">
                    <div><p class="text-xs font-bold uppercase tracking-wide text-orange-800">{{ $order->public_code }}</p><h2 class="mt-1 font-bold text-stone-950">Pedido del {{ $order->created_at->format('d/m/Y H:i') }}</h2><p class="mt-1 text-sm text-stone-600">{{ $order->items->count() }} {{ $order->items->count() === 1 ? 'producto' : 'productos' }}</p></div>
                    <div class="text-right"><p class="font-extrabold text-stone-950">${{ $order->total }}</p><p class="mt-1 text-sm font-semibold text-orange-800">{{ $order->status->label() }}</p></div>
                </a>
            @endforeach
            {{ $orders->links() }}
        @endif
    </div></main>
</x-app-layout>

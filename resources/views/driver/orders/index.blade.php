<x-app-layout>
    <x-slot name="header"><div><p class="ds-eyebrow">Reparto</p><h1 class="mt-2 text-2xl font-extrabold text-stone-950">Mis entregas</h1></div></x-slot>
    <main class="py-8"><div class="mx-auto max-w-5xl space-y-5 px-4 sm:px-6 lg:px-8">
        @if (session('status'))<div class="rounded-xl border border-green-200 bg-green-50 p-4 text-green-800">{{ session('status') }}</div>@endif
        @if ($orders->isEmpty())<div class="ds-empty-state"><span class="text-5xl" aria-hidden="true">🛵</span><p>No tienes entregas activas asignadas.</p></div>@else
            @foreach ($orders as $order)
                <a href="{{ route('driver.orders.show', $order) }}" class="ds-panel-card flex flex-wrap items-center justify-between gap-4 p-5 transition hover:-translate-y-0.5">
                    <div><p class="text-xs font-bold uppercase tracking-wide text-orange-800">{{ $order->public_code }}</p><h2 class="mt-1 font-bold text-stone-950">{{ $order->customer->name }} · {{ $order->created_at->format('d/m/Y H:i') }}</h2><p class="mt-1 text-sm text-stone-600">{{ $order->delivery_street }}</p></div>
                    <div class="text-right"><p class="font-extrabold text-stone-950">${{ $order->total }}</p><p class="mt-1 text-sm font-semibold text-orange-800">{{ $order->status->label() }}</p></div>
                </a>
            @endforeach
            {{ $orders->links() }}
        @endif
    </div></main>
</x-app-layout>

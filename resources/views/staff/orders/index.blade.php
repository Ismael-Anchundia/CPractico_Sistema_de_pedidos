<x-app-layout>
    <x-slot name="header"><div><p class="ds-eyebrow">Operación</p><h1 class="mt-2 text-2xl font-extrabold text-stone-950">Cola de cocina</h1></div></x-slot>
    <main class="py-8"><div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
        <form method="GET" action="{{ route('staff.orders.index') }}" class="ds-panel-card grid gap-4 p-5 sm:grid-cols-[1fr_1fr_auto_auto] sm:items-end">
            <label class="block text-sm font-semibold text-stone-700">Estado<select name="status" class="ds-field mt-1 w-full"><option value="">Todos</option>@foreach ($statuses as $status)<option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>@endforeach</select></label>
            <label class="block text-sm font-semibold text-stone-700">Fecha<input type="date" name="date" value="{{ request('date') }}" class="ds-field mt-1 w-full"></label>
            <button class="ds-button ds-button-primary" type="submit">Filtrar</button><a class="ds-button ds-button-outline" href="{{ route('staff.orders.index') }}">Limpiar</a>
        </form>
        @if ($orders->isEmpty())<div class="ds-empty-state"><span class="text-5xl" aria-hidden="true">🍽️</span><p>No hay pedidos con estos filtros.</p></div>@else
            <div class="space-y-4">@foreach ($orders as $order)
                <a href="{{ route('staff.orders.show', $order) }}" class="ds-panel-card flex flex-wrap items-center justify-between gap-4 p-5 transition hover:-translate-y-0.5">
                    <div><p class="text-xs font-bold uppercase tracking-wide text-orange-800">{{ $order->public_code }}</p><h2 class="mt-1 font-bold text-stone-950">{{ $order->customer->name }} · {{ $order->created_at->format('d/m/Y H:i') }}</h2><p class="mt-1 text-sm text-stone-600">{{ $order->items->sum('quantity') }} productos</p></div>
                    <div class="text-right"><p class="font-extrabold text-stone-950">${{ $order->total }}</p><p class="mt-1 text-sm font-semibold text-orange-800">{{ $order->status->label() }}</p></div>
                </a>
            @endforeach</div>
            {{ $orders->links() }}
        @endif
    </div></main>
</x-app-layout>

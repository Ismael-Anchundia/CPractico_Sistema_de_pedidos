<x-app-layout>
    <x-slot name="header"><div><p class="ds-eyebrow">Tu información de entrega</p><h1 class="mt-2 text-2xl font-extrabold text-stone-950">Mis direcciones</h1></div></x-slot>
    <main class="py-8"><div class="mx-auto max-w-5xl space-y-5 px-4 sm:px-6 lg:px-8">
        @include('admin.partials.flash')
        <a href="{{ route('customer.addresses.create') }}" class="ds-button ds-button-primary">Agregar dirección</a>
        @if ($addresses->isEmpty())
            <div class="ds-empty-state"><p>Aún no tienes direcciones guardadas.</p><a href="{{ route('customer.addresses.create') }}" class="ds-button ds-button-primary">Guardar mi primera dirección</a></div>
        @else
            <div class="grid gap-4 sm:grid-cols-2">
                @foreach ($addresses as $address)
                    <article class="ds-panel-card p-5">
                        <div class="flex items-start justify-between gap-3"><div><h2 class="text-lg font-bold text-stone-950">{{ $address->label }}</h2><p class="mt-2 text-sm text-stone-700">{{ $address->street }}</p><p class="mt-1 text-sm text-stone-600">{{ $address->reference }}</p><p class="mt-2 text-sm text-stone-600">{{ $address->phone }}</p></div>
                            @if ($address->is_default)<span class="rounded-full bg-orange-100 px-3 py-1 text-xs font-bold text-orange-900">Predeterminada</span>@endif
                        </div>
                        <div class="mt-5 flex items-center gap-4"><a class="ds-text-link" href="{{ route('customer.addresses.edit', $address) }}">Editar</a><form method="POST" action="{{ route('customer.addresses.destroy', $address) }}" onsubmit="return confirm('¿Eliminar esta dirección?')">@csrf @method('DELETE')<button class="text-sm font-semibold text-red-700 underline">Eliminar</button></form></div>
                    </article>
                @endforeach
            </div>
            {{ $addresses->links() }}
        @endif
    </div></main>
</x-app-layout>

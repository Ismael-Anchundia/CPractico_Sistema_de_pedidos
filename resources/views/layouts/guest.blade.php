<x-site-layout>
    <main class="mx-auto flex w-full max-w-7xl flex-1 items-center justify-center px-4 py-12 sm:px-6 lg:px-8">
        <div class="ds-auth-card w-full max-w-lg">
            <a href="{{ route('home') }}" class="mb-6 inline-flex text-sm font-semibold text-orange-800 hover:text-orange-950">← Volver a DomiSabor</a>
            {{ $slot }}
        </div>
    </main>
</x-site-layout>

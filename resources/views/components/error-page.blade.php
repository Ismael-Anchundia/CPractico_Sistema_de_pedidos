@props(['code', 'title', 'message'])

<x-site-layout :title="$title">
    <main class="mx-auto flex w-full max-w-7xl flex-1 items-center justify-center px-4 py-16 sm:px-6 lg:px-8">
        <section class="ds-auth-card w-full max-w-2xl text-center">
            <p class="ds-eyebrow">DomiSabor · {{ $code }}</p>
            <h1 class="mt-3 text-3xl font-extrabold text-stone-950 sm:text-4xl">{{ $title }}</h1>
            <p class="mx-auto mt-4 max-w-xl leading-7 text-stone-600">{{ $message }}</p>
            <div class="mt-8 flex flex-wrap justify-center gap-3">
                <a class="ds-button ds-button-primary" href="{{ route('home') }}">Volver al inicio</a>
                <a class="ds-button ds-button-outline" href="{{ route('menu.index') }}">Ver el menú</a>
            </div>
        </section>
    </main>
</x-site-layout>

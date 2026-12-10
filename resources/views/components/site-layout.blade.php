<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'DomiSabor — comida rica, hasta tu puerta' }}</title>
    <meta name="description" content="Explora el menú de DomiSabor y disfruta los sabores que te gustan, recién preparados y hasta tu puerta.">
    <link rel="preconnect" href="https://fonts.bunny.net"><link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="ds-page font-sans antialiased">
    <div class="min-h-screen flex flex-col">
        <header class="ds-nav border-b">
            <nav aria-label="Navegación principal" class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-4 sm:px-6 lg:px-8">
                <a href="{{ route('home') }}" class="flex items-center gap-2 text-xl font-extrabold tracking-tight text-gray-900" aria-label="DomiSabor, inicio">
                    <span class="grid size-10 place-items-center rounded-2xl bg-orange-600 text-white" aria-hidden="true">D</span>
                    <span>Domi<span class="text-orange-700">Sabor</span></span>
                </a>
                <div class="flex flex-wrap items-center justify-end gap-x-4 gap-y-2">
                    <a class="ds-nav-link" href="{{ route('menu.index') }}">Menú</a>
                    @auth
                        @php($role = auth()->user()->role)
                        <span class="hidden rounded-full bg-orange-100 px-3 py-1 text-xs font-bold text-orange-900 md:inline-flex">{{ $role->label() }}</span>

                        @if ($role->value === 'cliente')
                            <a class="ds-nav-link" href="{{ route('customer.cart.index') }}">Carrito</a>
                            <a class="ds-nav-link" href="{{ route('customer.addresses.index') }}">Direcciones</a>
                            <a class="ds-nav-link" href="{{ route('customer.orders.index') }}">Mis pedidos</a>
                        @endif

                        @if (in_array($role->value, ['operador', 'administrador'], true))
                            <a class="ds-nav-link" href="{{ route('staff.orders.index') }}">Cola de pedidos</a>
                        @endif

                        @if ($role->value === 'repartidor')
                            <a class="ds-nav-link" href="{{ route('driver.orders.index') }}">Mis entregas</a>
                        @endif

                        @if ($role->value === 'administrador')
                            <a class="ds-nav-link" href="{{ route('admin.categories.index') }}">Categorías</a>
                            <a class="ds-nav-link" href="{{ route('admin.products.index') }}">Productos</a>
                        @endif

                        <a class="ds-nav-link" href="{{ route($role->dashboardRouteName()) }}">Mi panel</a>
                        <a class="ds-nav-link" href="{{ route('profile.edit') }}">Mi cuenta</a>
                        <form method="POST" action="{{ route('logout') }}">@csrf<button class="ds-nav-link" type="submit">Salir</button></form>
                    @else
                        <a class="ds-nav-link hidden sm:inline-flex" href="{{ route('login') }}">Iniciar sesión</a>
                        <a class="ds-button ds-button-primary" href="{{ route('register') }}">Registrarse</a>
                    @endauth
                </div>
            </nav>
        </header>

        @isset($header)
            <div class="ds-section-heading">
                <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">{{ $header }}</div>
            </div>
        @endisset

        <main class="flex-1">{{ $slot }}</main>

        <footer class="ds-footer mt-12">
            <div class="mx-auto flex max-w-7xl flex-col gap-3 px-4 py-8 text-sm sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
                <a href="{{ route('home') }}" class="font-bold text-white">DomiSabor</a>
                <p>Hecho con cariño para compartir buenos sabores.</p>
                <a class="text-orange-200 hover:text-white" href="{{ route('menu.index') }}">Explorar menú</a>
            </div>
        </footer>
    </div>
</body>
</html>

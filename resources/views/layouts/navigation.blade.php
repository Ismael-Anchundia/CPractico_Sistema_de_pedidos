<nav x-data="{ open: false }" class="ds-nav border-b">
    @php($dashboardRoute = Auth::user()->role->dashboardRouteName())
    <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:px-8">
        <a href="{{ route('home') }}" class="flex items-center gap-2 text-xl font-extrabold tracking-tight text-gray-900">
            <span class="grid size-10 place-items-center rounded-2xl bg-orange-600 text-white">D</span><span>Domi<span class="text-orange-700">Sabor</span></span>
        </a>
        <div class="hidden flex-wrap items-center gap-5 sm:flex">
            <span class="rounded-full bg-orange-100 px-3 py-1 text-xs font-bold text-orange-900">{{ Auth::user()->role->label() }}</span>
            <a class="ds-nav-link" href="{{ route('home') }}">Inicio</a>
            <a class="ds-nav-link" href="{{ route('menu.index') }}">Menú</a>
            @if (Auth::user()->role->value === 'cliente')
                <a class="ds-nav-link" href="{{ route('customer.cart.index') }}">Carrito</a>
                <a class="ds-nav-link" href="{{ route('customer.addresses.index') }}">Direcciones</a>
                <a class="ds-nav-link" href="{{ route('customer.orders.index') }}">Mis pedidos</a>
            @endif
            @if (in_array(Auth::user()->role->value, ['operador', 'administrador'], true))
                <a class="ds-nav-link" href="{{ route('staff.orders.index') }}">Cola de pedidos</a>
            @endif
            @if (Auth::user()->role->value === 'repartidor')
                <a class="ds-nav-link" href="{{ route('driver.orders.index') }}">Mis entregas</a>
            @endif
            @if (Auth::user()->role->value === 'administrador')
                <a class="ds-nav-link" href="{{ route('admin.categories.index') }}">Categorías</a>
                <a class="ds-nav-link" href="{{ route('admin.products.index') }}">Productos</a>
            @endif
            <a class="ds-button ds-button-outline" href="{{ route($dashboardRoute) }}">Mi panel</a>
            <a class="ds-nav-link" href="{{ route('profile.edit') }}">Mi cuenta</a>
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="ds-nav-link" type="submit">Cerrar sesión</button></form>
        </div>
        <button @click="open = ! open" class="ds-button ds-button-outline sm:hidden" aria-label="Abrir menú" :aria-expanded="open.toString()">Menú</button>
    </div>
    <div x-show="open" x-cloak class="border-t border-orange-100 px-4 py-3 sm:hidden">
        <div class="mx-auto flex max-w-7xl flex-col items-start gap-3">
            <span class="rounded-full bg-orange-100 px-3 py-1 text-xs font-bold text-orange-900">{{ Auth::user()->role->label() }}</span>
            <a class="ds-nav-link" href="{{ route('home') }}">Inicio</a><a class="ds-nav-link" href="{{ route('menu.index') }}">Menú</a>
            @if (Auth::user()->role->value === 'cliente')
                <a class="ds-nav-link" href="{{ route('customer.cart.index') }}">Carrito</a><a class="ds-nav-link" href="{{ route('customer.addresses.index') }}">Direcciones</a><a class="ds-nav-link" href="{{ route('customer.orders.index') }}">Mis pedidos</a>
            @endif
            @if (in_array(Auth::user()->role->value, ['operador', 'administrador'], true))
                <a class="ds-nav-link" href="{{ route('staff.orders.index') }}">Cola de pedidos</a>
            @endif
            @if (Auth::user()->role->value === 'repartidor')
                <a class="ds-nav-link" href="{{ route('driver.orders.index') }}">Mis entregas</a>
            @endif
            @if (Auth::user()->role->value === 'administrador')
                <a class="ds-nav-link" href="{{ route('admin.categories.index') }}">Categorías</a><a class="ds-nav-link" href="{{ route('admin.products.index') }}">Productos</a>
            @endif
            <a class="ds-nav-link" href="{{ route($dashboardRoute) }}">Mi panel</a><a class="ds-nav-link" href="{{ route('profile.edit') }}">Mi cuenta</a>
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="ds-nav-link" type="submit">Cerrar sesión</button></form>
        </div>
    </div>
</nav>

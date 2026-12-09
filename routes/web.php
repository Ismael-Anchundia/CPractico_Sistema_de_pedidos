<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Customer\AddressController;
use App\Http\Controllers\Customer\CartController;
use App\Http\Controllers\Customer\OrderController;
use App\Http\Controllers\Driver\OrderController as DriverOrderController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Staff\OrderController as StaffOrderController;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::get('/menu', MenuController::class)->name('menu.index');

Route::get('/dashboard', function () {
    /** @var User $user */
    $user = Auth::user();

    return redirect()->route($user->role->dashboardRouteName());
})->middleware('auth')->name('dashboard');

Route::middleware(['auth', 'role:cliente'])->get('/cliente', function () {
    return view('dashboards.cliente');
})->name('customer.dashboard');

Route::middleware(['auth', 'role:cliente'])->prefix('cliente')->name('customer.')->group(function (): void {
    Route::get('/carrito', [CartController::class, 'index'])->name('cart.index');
    Route::post('/carrito/items', [CartController::class, 'store'])->name('cart.items.store');
    Route::patch('/carrito/items/{productId}', [CartController::class, 'update'])->whereNumber('productId')->name('cart.items.update');
    Route::delete('/carrito/items/{productId}', [CartController::class, 'destroy'])->whereNumber('productId')->name('cart.items.destroy');
    Route::delete('/carrito', [CartController::class, 'clear'])->name('cart.clear');

    Route::resource('direcciones', AddressController::class)->except('show')->names('addresses')->parameters(['direcciones' => 'address']);

    Route::get('/confirmar-pedido', [OrderController::class, 'checkout'])->name('orders.checkout');
    Route::post('/pedidos', [OrderController::class, 'store'])->name('orders.store');
    Route::get('/pedidos', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/pedidos/{order}', [OrderController::class, 'show'])->whereNumber('order')->name('orders.show');
    Route::post('/pedidos/{order}/cancelar', [OrderController::class, 'cancel'])->whereNumber('order')->name('orders.cancel');
});

Route::middleware(['auth', 'role:operador,administrador'])->get('/operador', function () {
    return view('dashboards.operador');
})->name('staff.dashboard');

Route::middleware(['auth', 'role:operador,administrador'])->prefix('operador')->name('staff.')->group(function (): void {
    Route::get('/pedidos', [StaffOrderController::class, 'index'])->name('orders.index');
    Route::get('/pedidos/{order}', [StaffOrderController::class, 'show'])->whereNumber('order')->name('orders.show');
    Route::patch('/pedidos/{order}/repartidor', [StaffOrderController::class, 'assignDriver'])->whereNumber('order')->name('orders.assign-driver');
    Route::patch('/pedidos/{order}/estado', [StaffOrderController::class, 'updateStatus'])->whereNumber('order')->name('orders.update-status');
});

Route::middleware(['auth', 'role:repartidor'])->prefix('repartidor')->name('driver.')->group(function (): void {
    Route::get('/', function () {
        return view('dashboards.repartidor');
    })->name('dashboard');
    Route::get('/pedidos', [DriverOrderController::class, 'index'])->name('orders.index');
    Route::get('/pedidos/{order}', [DriverOrderController::class, 'show'])->whereNumber('order')->name('orders.show');
    Route::patch('/pedidos/{order}/estado', [DriverOrderController::class, 'updateStatus'])->whereNumber('order')->name('orders.update-status');
});

Route::middleware(['auth', 'role:administrador'])
    ->get('/administrador', AdminDashboardController::class)
    ->name('admin.dashboard');

Route::middleware(['auth', 'role:administrador'])->prefix('administrador')->name('admin.')->group(function (): void {
    Route::resource('categorias', CategoryController::class)->except('show')->names('categories')->parameters(['categorias' => 'category']);
    Route::resource('productos', ProductController::class)->except(['show', 'destroy'])->names('products')->parameters(['productos' => 'product']);
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';

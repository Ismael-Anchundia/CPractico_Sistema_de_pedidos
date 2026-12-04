<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\ProfileController;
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

Route::middleware(['auth', 'role:operador,administrador'])->get('/operador', function () {
    return view('dashboards.operador');
})->name('staff.dashboard');

Route::middleware(['auth', 'role:repartidor'])->get('/repartidor', function () {
    return view('dashboards.repartidor');
})->name('driver.dashboard');

Route::middleware(['auth', 'role:administrador'])->get('/administrador', function () {
    return view('dashboards.administrador');
})->name('admin.dashboard');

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

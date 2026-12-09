<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\ProductAdminController;
use App\Models\Product;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('home');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::view('/registro', 'auth.register')->name('register');
    Route::post('/registro', [AuthController::class, 'register'])->name('register.store');
    Route::view('/iniciar-sesion', 'auth.login')->name('login');
    Route::post('/iniciar-sesion', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.store');
});

Route::post('/cerrar-sesion', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::view('/catalogo', 'catalog.index')->name('catalog.index');

Route::middleware(['auth', 'can:manage-products'])->prefix('admin/productos')->name('admin.products.')->controller(ProductAdminController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('/', 'store')->name('store');
    Route::delete('/{product}', 'destroy')->name('destroy');
});

Route::prefix('carrito')->name('cart.')->controller(CartController::class)->group(function () {
    Route::get('/', 'show')->name('show');
    Route::post('/productos/{product}', 'add')->block()->name('add');
    Route::patch('/productos/{product}', 'update')->block()->name('update');
    Route::delete('/productos/{id}', 'remove')->whereNumber('id')->block()->name('remove');
    Route::post('/confirmar', 'confirm')->middleware('auth')->block()->name('confirm');
});
Route::view('/creditos-imagenes', 'catalog.image-credits')->name('images.credits');

Route::get('/catalogo/{product:sku}', function (Product $product) {
    return view('catalog.show', ['product' => $product->loadMissing('category')]);
})->name('catalog.show');

Route::get('/demo/livewire', function () {
    abort_unless(app()->environment(['local', 'testing']), 404);

    return view('livewire-demo');
})->name('demo.livewire');

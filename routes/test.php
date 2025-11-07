<?php

// use App\Http\Controllers\AddstackController;
// use App\Http\Controllers\InventoryController;
// use App\Http\Controllers\MenusController;
// use App\Http\Controllers\OrderController;
// use App\Http\Controllers\PoSController;
// use App\Http\Controllers\ProductInformationController;
// use App\Http\Controllers\SellingProductController;
// use Illuminate\Support\Facades\Route;
// use Inertia\Inertia;

// Route::get('/', function () {
//     return Inertia::render('Welcome');
// })->name('home');

// Route::get('/dashboard', function () {
//     return Inertia::render('Dashboard');
// })->middleware(['auth', 'verified'])->name('dashboard');

// /**
//  * ADMIN – full control
//  */
// Route::middleware(['auth', 'verified', 'role:admin'])->group(function () {
//     Route::resource('products', ProductInformationController::class);
//     Route::resource('inventory', InventoryController::class);
//     Route::resource('addstack', AddstackController::class);
//     Route::resource('sellingproduct', SellingProductController::class);
//     Route::resource('menus', MenusController::class);
//     Route::resource('pos', PoSController::class);
//     Route::resource('orders', OrderController::class);
// });

// /**
//  * SUPERVISOR – lahat maliban sa products
//  */
// Route::middleware(['auth', 'verified', 'role:supervisor'])->group(function () {
//     Route::resource('inventory', InventoryController::class);
//     Route::resource('addstack', AddstackController::class);
//     Route::resource('sellingproduct', SellingProductController::class);
//     Route::resource('menus', MenusController::class);
//     Route::resource('pos', PoSController::class);
//     Route::resource('orders', OrderController::class);
// });

// /**
//  * CASHIER – pos, addstack, inventory lang
//  */
// Route::middleware(['auth', 'verified', 'role:cashier'])->group(function () {
//     Route::resource('inventory', InventoryController::class)->only(['index','show','store','update']);
//     Route::resource('addstack', AddstackController::class)->only(['index','show','store','update']);
//     Route::resource('pos', PoSController::class)->only(['index','store']);
// });

// require __DIR__.'/settings.php';
// require __DIR__.'/auth.php';
<?php

use App\Http\Controllers\AddstackController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuditController;
use App\Http\Controllers\BirCertificateController;
use App\Http\Controllers\CcmsRatingsController;
use App\Http\Controllers\CcmsTargetController;
use App\Http\Controllers\CcmsUserController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\MenusController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PoSController;
use App\Http\Controllers\ProductInformationController;
use App\Http\Controllers\SellingProductController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KioskController;

/*
|--------------------------------------------------------------------------
| Default access
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
	return Inertia::render('Welcome');
})->name('home');

Route::controller(KioskController::class)->prefix('kiosk')->group(function (){
    Route::get('/', 'index')->name('kiosk.index');
    Route::post('/add-to-cart', 'addToCart')->name('kiosk.addToCart');
    Route::get('/cart', 'viewCart')->name('kiosk.cart');
    Route::put('/cart/{productId}', 'updateCart')->name('kiosk.updateCart');
    Route::delete('/cart/{productId}', 'removeFromCart')->name('kiosk.removeFromCart');
    Route::post('/checkout', 'checkout')->name('kiosk.checkout');
    Route::get('/success/{code}', 'success')->name('kiosk.success');
    Route::delete('/clear-cart', 'clearCart')->name('kiosk.clearCart');
});

Route::get('/ccms/rate/{transaction}', [CcmsUserController::class, 'showRatingForm'])->name('ccmsuser.rate');
Route::post('/ccms/rate/{transaction}', [CcmsUserController::class, 'submitRating'])->name('ccmsuser.submitRating');
Route::get('/ccms/thankyou/{transaction}', [CcmsUserController::class, 'thankYou'])->name('ccmsuser.thankyou');

Route::controller(AttendanceController::class)->group(function () {
	Route::get('/attendance', 'index')->name('attendance.index');
	Route::post('/attendance', 'store')->name('attendance.store');
	Route::post('/attendance/verify', 'verify')->name('attendance.verify');
});

// Route::get('/dashboard', function() {
// 	$user = Auth::user();
// 	if ($user->role?->name === 'admin') return Inertia::render('Dashboard');
// 	if ($user->role?->name === 'supervisor') return Inertia::render('Dashboard');
// 	if ($user->role?->name === 'cashier') return Inertia::render('Dashboard');
// })->middleware(['auth', 'verified'])->name('dashboard');

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

/*
|--------------------------------------------------------------------------
| ROLE-BASED ROUTES 
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'verified'])->group(function () {
	
	/*
	|--------------------------------------------------------------------------
	| ADMIN ONLY ROUTES
	|--------------------------------------------------------------------------
	*/
	
	// Products - Admin lang
	Route::controller(ProductInformationController::class)->middleware('role:admin')->group(function(){
		Route::get('/products', 'index')->name('products.index');
		Route::put('/products/{id}', 'update')->name('products.update');
		Route::delete('/products/{id}', 'destroy')->name('products.destroy');
		Route::get('/products/show/{id}', 'show')->name('products.show');
		Route::get('/products/create' , 'create')->name('products.create');
		Route::post('/products', 'store')->name('products.store');
		Route::patch('/products/{id}/toggle', 'toggle')->name('products.toggle');
	});

	// Users - Admin lang  
	Route::controller(UserController::class)->middleware('role:admin')->group(function () {
		Route::get('/users', 'index')->name('users.index');
		Route::get('/users/create', 'create')->name('users.create');
		Route::post('/users/create', 'store')->name('users.store');
		Route::delete('/users/{id}', 'destroy')->name('users.destroy');
		Route::get('/users/show', 'showadmin')->name('users.showadmin');
	});

	Route::controller(AttendanceController::class)->middleware('role:admin')->group(function (){
		Route::post('/attendance/history', 'history')->name('attendance.history');
		Route::get('/attendance/ShowAttendance', 'show')->name('attendance.show');
	});

	Route::controller(CcmsUserController::class)->middleware('role:admin')->group(function (){
		Route::get('/ccms', 'index')->name('ccmsuser.index');
		Route::post('/ccms', 'store')->name('ccmsuser.store');
		Route::delete('/ccms/{id}', 'destroy')->name('ccmsuser.destroy');
		Route::get('/ccms/show/{id}', 'show')->name('ccmsuser.show');
		Route::patch('/ccms/{id}/toggle', 'toggle')->name('ccmsuser.toggle');
	});

	Route::controller(CcmsTargetController::class)->middleware('role:admin')->group(function (){
        Route::get('/ccmstarget', 'index')->name('ccmstarget.index');
		Route::post('/ccmstarget', 'store')->name('ccmstarget.store');
		Route::patch('/ccmstarget/{id}/toggle', 'toggle')->name('ccmstarget.toggle');
		Route::delete('/ccmstarget/{id}', 'destroy')->name('ccmstarget.destroy');
		Route::put('/ccmstarget/{id}', 'update')->name('ccmstarget.update');
	});

	Route::controller(CcmsRatingsController::class)->middleware('role:admin')->group(function (){
		Route::get('/ccmsevaluation', 'index')->name('ccmsrating.index');
		Route::get('/ccmsevaluation/{id}', 'show')->name('ccmsrating.show');
	});

	Route::controller(BirCertificateController::class)->middleware('role:admin')->group(function (){
		Route::get('/bir', 'index')->name('bir.index');
		Route::get('/bir/create', 'create')->name('bir.create');
		Route::post('/bir/create', 'store')->name('bir.store');
		Route::delete('/bir/{id}', 'destroy')->name('bir.destroy');
	});

	Route::controller(AuditController::class)->middleware('role:admin')->group(function (){
		Route::get('/audit', 'index')->name('audit.index');
		Route::get('/audit/export', 'export')->name('audit.export');
	});

	/*
	|--------------------------------------------------------------------------
	| ADMIN, SUPERVISOR, CASHIER ROUTES
	|--------------------------------------------------------------------------
	*/

	// Inventory - Admin, Supervisor, Cashier
	Route::controller(InventoryController::class)->middleware('role:admin,supervisor,cashier')->group(function (){
		Route::get('/inventory', 'index')->name('inventory.index');
		Route::get('/inventory/show/{transactionCode}', 'show')->name('inventory.show');
		Route::post('/inventory', 'store')->name('inventory.store');
		Route::put('/inventory/{id}', 'update')->name('inventory.update');
	});

	// Addstack - Admin, Supervisor, Cashier
	Route::controller(AddstackController::class)->middleware('role:admin,supervisor,cashier')->group(function (){
		Route::get('/addstack', 'index')->name('addstack.index');
		Route::get('/addstack/show/{transactionCode}', 'show')->name('addstack.show');
		Route::post('/addstack', 'store')->name('addstack.store');
		Route::put('/addstack/{id}', 'update')->name('addstack.update');
	});

	// POS - Admin, Supervisor, Cashier
	Route::controller(PoSController::class)->middleware('role:admin,supervisor,cashier')->group(function () {
		Route::get('/pos', 'index')->name('pos.index');
		Route::post('/pos/cart/add', 'addToCart')->name('pos.addToCart');
		Route::get('/pos/cart', 'viewCart')->name('pos.cart');
		Route::put('/pos/cart/{cart}', 'updateCart')->name('pos.updateCart');
		Route::delete('/pos/cart/{cart}', 'removeFromCart')->name('pos.removeFromCart');
		Route::post('/pos/checkout', 'checkout')->name('pos.checkout');
		Route::get('/pos/success/{code}', 'success')->name('pos.success');
		Route::delete('/pos/clear-cart', 'clearCart')->name('pos.clearCart');

	});

	// Orders - Admin, Supervisor, Cashier  
	Route::controller(OrderController::class)->middleware('role:admin,supervisor,cashier')->group(function (){
		Route::get('/orders', 'index')->name('orders.index');
		Route::get('/orders/daily-sales', 'dailySales')->middleware('role:admin')->name('orders.daily-sales');
		Route::get('/orders/{id}', 'show')->name('orders.show');
		Route::post('/orders/{id}/status', 'updateStatus')->name('orders.updateStatus');
		Route::get('/orders/{id}/items', [OrderController::class, 'items'])->name('orders.items');
	});

	/*
	|--------------------------------------------------------------------------
	| ADMIN, SUPERVISOR ONLY ROUTES
	|--------------------------------------------------------------------------
	*/

	// SellingProduct - Admin, Supervisor
	Route::controller(SellingProductController::class)->middleware('role:admin,supervisor')->group(function (){
		Route::get('/sellingproduct', 'index')->name('sellingproduct.index');
		Route::get('/sellingproduct/create', 'create')->name('sellingproduct.create');
		Route::post('/sellingproduct/create', 'store')->name('sellingproduct.store');
		Route::get('/sellingproduct/show/{encryptedID}', 'show')->name('sellingproduct.show');
		Route::delete('/sellingproduct/{id}', 'destroy')->name('sellingproduct.destroy');
		Route::patch('/sellingproduct/{id}/toggle', 'toggle')->name('sellingproduct.toggle');
		Route::put('/sellingproduct/{id}', 'update')->name('sellingproduct.update');
	});

	// Menus - Admin, Supervisor
	Route::controller(MenusController::class)->middleware('role:admin,supervisor')->group(function (){
		Route::get('/menus', 'index')->name('menus.index');
		Route::post('/menus', 'store')->name('menus.store');
		Route::patch('/menus/{id}/toggle', 'toggle')->name('menus.toggle');
		Route::put('/menus/{id}', 'update')->name('menus.update');
		Route::delete('/menus/{id}', 'destroy')->name('menus.destroy');
	});

});

Route::get('/check-role', function () {
	$user = Auth::user();

	return [
		'user_id' => $user->id,
		'role_id' => $user->role_id,
		'role_name' => $user->role?->name,
		// 'all_props' => $user->toArray(), // comment out
		'all_props' => [
			'id' => $user->id,
			'name' => $user->name,
			'email' => $user->email,
			'role_id' => $user->role_id,
		],
	];
});

Route::post('/refresh-session', function () {
    // Touch the session to keep it alive
    session()->put('last_activity', now());
    return response()->noContent(); // 204
})->middleware('web');


require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
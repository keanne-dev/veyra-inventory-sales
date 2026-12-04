<?php

use App\Http\Controllers\BusinessController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\StockMovementController;
use App\Http\Controllers\SupplierController;
use Illuminate\Support\Facades\Route;

/**
 * The marketing landing page comes later. For now, send people straight to
 * the app: signed-in users to the dashboard, guests to the login screen.
 */
Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

/*
 * Domain routes. `business` redirects accounts that have not created or joined
 * a business yet, so every controller below can assume a tenant exists.
 * Authorization (which role may do what) is handled by policies.
 */
/*
 * Onboarding. Kept outside the `business` middleware group: it is the screen
 * that creates the business every other domain route requires.
 */
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/business/create', [BusinessController::class, 'create'])->name('business.create');
    Route::post('/business', [BusinessController::class, 'store'])->name('business.store');
});

Route::middleware(['auth', 'verified', 'business'])->group(function () {
    Route::resource('products', ProductController::class)->except(['show']);

    // The stock ledger. Movements are created, never updated or deleted.
    Route::get('/stock', [StockMovementController::class, 'index'])->name('stock.index');
    Route::post('/products/{product}/stock', [StockMovementController::class, 'store'])->name('stock.store');

    // Sales. No update route: a sale is voided, which writes a reversal.
    Route::get('/sales', [SaleController::class, 'index'])->name('sales.index');
    Route::get('/sales/create', [SaleController::class, 'create'])->name('sales.create');
    Route::post('/sales', [SaleController::class, 'store'])->name('sales.store');
    Route::get('/sales/{sale}', [SaleController::class, 'show'])->name('sales.show');
    Route::post('/sales/{sale}/void', [SaleController::class, 'void'])->name('sales.void');

    // Purchases. Like sales, no update route: a mistake is voided, not edited.
    Route::get('/purchases', [PurchaseController::class, 'index'])->name('purchases.index');
    Route::get('/purchases/create', [PurchaseController::class, 'create'])->name('purchases.create');
    Route::post('/purchases', [PurchaseController::class, 'store'])->name('purchases.store');
    Route::get('/purchases/{purchase}', [PurchaseController::class, 'show'])->name('purchases.show');
    Route::post('/purchases/{purchase}/void', [PurchaseController::class, 'void'])->name('purchases.void');

    Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
    Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
    Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

    // Suppliers. Deletes are soft, so purchase history keeps its source.
    Route::resource('suppliers', SupplierController::class)->except(['show']);
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';

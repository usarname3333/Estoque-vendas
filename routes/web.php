<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware(['auth', EnsureUserIsActive::class])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Perfil e alteração de senha (a rota password.update vem de routes/auth.php)
    Route::get('/perfil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/perfil', [ProfileController::class, 'update'])->name('profile.update');

    // ---- Produtos (consulta: todos | escrita: admin) ----
    Route::get('produtos', [ProductController::class, 'index'])->name('products.index');
    Route::middleware('can:manage-catalog')->group(function () {
        Route::get('produtos/novo', [ProductController::class, 'create'])->name('products.create');
        Route::post('produtos', [ProductController::class, 'store'])->name('products.store');
        Route::get('produtos/{product}/editar', [ProductController::class, 'edit'])->name('products.edit');
        Route::put('produtos/{product}', [ProductController::class, 'update'])->name('products.update');
        Route::patch('produtos/{product}/status', [ProductController::class, 'toggle'])->name('products.toggle');
    });
    Route::get('produtos/{product}', [ProductController::class, 'show'])->name('products.show');

    // ---- Categorias ----
    Route::get('categorias', [CategoryController::class, 'index'])->name('categories.index');
    Route::middleware('can:manage-catalog')->group(function () {
        Route::get('categorias/nova', [CategoryController::class, 'create'])->name('categories.create');
        Route::post('categorias', [CategoryController::class, 'store'])->name('categories.store');
        Route::get('categorias/{category}/editar', [CategoryController::class, 'edit'])->name('categories.edit');
        Route::put('categorias/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::delete('categorias/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');
    });

    // ---- Fornecedores ----
    Route::get('fornecedores', [SupplierController::class, 'index'])->name('suppliers.index');
    Route::middleware('can:manage-catalog')->group(function () {
        Route::get('fornecedores/novo', [SupplierController::class, 'create'])->name('suppliers.create');
        Route::post('fornecedores', [SupplierController::class, 'store'])->name('suppliers.store');
        Route::get('fornecedores/{supplier}/editar', [SupplierController::class, 'edit'])->name('suppliers.edit');
        Route::put('fornecedores/{supplier}', [SupplierController::class, 'update'])->name('suppliers.update');
        Route::patch('fornecedores/{supplier}/status', [SupplierController::class, 'toggle'])->name('suppliers.toggle');
    });
    Route::get('fornecedores/{supplier}', [SupplierController::class, 'show'])->name('suppliers.show');

    // ---- Entradas / compras ----
    Route::get('entradas', [PurchaseController::class, 'index'])->name('purchases.index');
    Route::middleware('can:receive-stock')->group(function () {
        Route::get('entradas/nova', [PurchaseController::class, 'create'])->name('purchases.create');
        Route::post('entradas', [PurchaseController::class, 'store'])->middleware('throttle:30,1')->name('purchases.store');
        Route::post('entradas/{purchase}/confirmar', [PurchaseController::class, 'confirm'])->middleware('throttle:30,1')->name('purchases.confirm');
    });
    Route::post('entradas/{purchase}/cancelar', [PurchaseController::class, 'cancel'])
        ->middleware(['can:cancel-purchase', 'throttle:30,1'])->name('purchases.cancel');
    Route::get('entradas/{purchase}', [PurchaseController::class, 'show'])->name('purchases.show');

    // ---- Vendas / PDV ----
    Route::get('vendas', [SaleController::class, 'index'])->name('sales.index');
    Route::middleware('can:sell')->group(function () {
        Route::get('pdv', [SaleController::class, 'create'])->name('sales.create');
        Route::get('pdv/produtos', [SaleController::class, 'search'])->middleware('throttle:120,1')->name('sales.search');
        Route::post('vendas', [SaleController::class, 'store'])->middleware('throttle:30,1')->name('sales.store');
    });
    Route::post('vendas/{sale}/cancelar', [SaleController::class, 'cancel'])
        ->middleware(['can:cancel-sale', 'throttle:30,1'])->name('sales.cancel');
    Route::get('vendas/{sale}/comprovante', [SaleController::class, 'receipt'])->name('sales.receipt');
    Route::get('vendas/{sale}', [SaleController::class, 'show'])->name('sales.show');

    // ---- Estoque ----
    Route::get('estoque/movimentacoes', [StockController::class, 'movements'])->name('stock.movements');
    Route::get('estoque/alertas', [StockController::class, 'alerts'])->name('stock.alerts');
    Route::middleware('can:adjust-stock')->group(function () {
        Route::get('estoque/ajuste', [StockController::class, 'adjustForm'])->name('stock.adjust.form');
        Route::post('estoque/ajuste', [StockController::class, 'adjust'])->middleware('throttle:30,1')->name('stock.adjust');
    });

    // ---- Administração ----
    Route::middleware('can:view-reports')->group(function () {
        Route::get('relatorios', [ReportController::class, 'index'])->name('reports.index');
        Route::get('relatorios/exportar/{dataset}', [ReportController::class, 'export'])->name('reports.export');
    });

    Route::middleware('can:manage-users')->group(function () {
        Route::get('usuarios', [UserController::class, 'index'])->name('users.index');
        Route::get('usuarios/novo', [UserController::class, 'create'])->name('users.create');
        Route::post('usuarios', [UserController::class, 'store'])->name('users.store');
        Route::get('usuarios/{user}/editar', [UserController::class, 'edit'])->name('users.edit');
        Route::put('usuarios/{user}', [UserController::class, 'update'])->name('users.update');
    });

    Route::middleware('can:manage-settings')->group(function () {
        Route::get('configuracoes', [SettingController::class, 'edit'])->name('settings.edit');
        Route::put('configuracoes', [SettingController::class, 'update'])->name('settings.update');
    });

    Route::get('auditoria', [AuditLogController::class, 'index'])->middleware('can:view-audit')->name('audit.index');
});

require __DIR__ . '/auth.php';

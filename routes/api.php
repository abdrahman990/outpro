<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\InventoryMovementController;
use App\Http\Controllers\API\ItemController;
use App\Http\Controllers\API\NotificationsController;
use App\Http\Controllers\API\PurchaseInvoiceController;
use App\Http\Controllers\API\ReportsController;
use App\Http\Controllers\API\SaleInvoiceController;
use App\Http\Controllers\API\StatisticsController;
use App\Http\Controllers\API\SupplierController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');


Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::apiResource('suppliers', SupplierController::class);
    Route::post('/suppliers/{id}/pay-debt', [SupplierController::class, 'payDebt']);
    Route::get('/suppliers/{id}/balance-status', [SupplierController::class, 'getBalanceStatus']);
    Route::apiResource('purchase-invoices', PurchaseInvoiceController::class);
    Route::apiResource('items', ItemController::class);
    Route::post('/items/search', [ItemController::class, 'search']);
    Route::post('/items/sell-single', [ItemController::class, 'sellSingle']);
    Route::apiResource('sale-invoices', SaleInvoiceController::class);
    Route::get('/statistics', [StatisticsController::class, 'index']);
    Route::get('/reports/sales', [ReportsController::class, 'sales']);
    Route::get('/reports/inventory', [ReportsController::class, 'inventory']);
    Route::get('/notifications', [NotificationsController::class, 'index']);
    Route::post('/notifications/{id}/mark-as-read', [NotificationsController::class, 'markAsRead']);
    
    // Inventory Movements Routes
    Route::get('/inventory-movements', [InventoryMovementController::class, 'index']);
    Route::get('/inventory-movements/statistics', [InventoryMovementController::class, 'statistics']);
    Route::get('/inventory-movements/report', [InventoryMovementController::class, 'report']);
    Route::get('/inventory-movements/item/{itemId}', [InventoryMovementController::class, 'getItemMovements']);
    Route::post('/inventory-movements/manual-adjustment', [InventoryMovementController::class, 'addManualAdjustment']);
});






// routes/api.php
Route::middleware('auth:sanctum')->get('/check', function (Request $request) {
    return response()->json([
        'message' => 'تم التحقق بنجاح ✅',
        'user' => $request->user()
    ]);
});

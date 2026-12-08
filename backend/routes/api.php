<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\BankMutationController;
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/public/invoices/{uuid}/pay', [InvoiceController::class, 'getSnapToken']);
Route::get('/public/invoices/{uuid}', [InvoiceController::class, 'showPublic']);
Route::post('/mutations/brimo-webhook', [BankMutationController::class, 'handleBrimoWebhook']);
Route::get('/mutations', [BankMutationController::class, 'index']); // Opsional: bisa dipindah ke dalam middleware auth:sanctum

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/invoices/dashboard-stats', [InvoiceController::class, 'statistics']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/user', function (Request $request) {
        return $request->user();
    });
});

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    Route::apiResource('clients', ClientController::class);
    Route::apiResource('invoices', InvoiceController::class);
    Route::apiResource('items', ItemController::class);
});


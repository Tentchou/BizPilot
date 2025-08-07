<?php

use App\Models\User;
use App\Models\Invitation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\RoleController;
use Illuminate\Support\Facades\Password;
use Laravel\Socialite\Facades\Socialite;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\InvitationController;
use Illuminate\Validation\ValidationException;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/verify-2fa', [AuthController::class, 'verifyTwoFactor']);
Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
Route::post('/reset-password', [AuthController::class, 'resetPassword']);
Route::get('/auth/google/redirect', [AuthController::class, 'redirectToGoogle']);
Route::get('/auth/google/callback', [AuthController::class, 'handleGoogleCallback']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', [AuthController::class, 'user']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // Routes pour les entreprises
    Route::prefix('companies')->group(function () {
        Route::get('/', [CompanyController::class, 'index']);
        Route::post('/', [CompanyController::class, 'store']);
        Route::get('/{company}', [CompanyController::class, 'show']);
        Route::put('/{company}', [CompanyController::class, 'update']);
        Route::delete('/{company}', [CompanyController::class, 'destroy']);
        Route::post('/{company}/users', [CompanyController::class, 'assignUser']);
        Route::get('/{company}/statistics', [CompanyController::class, 'statistics']);

        Route::prefix('{company}/customers')->group(function () {
            Route::get('/', [CustomerController::class, 'index']);
            Route::post('/', [CustomerController::class, 'store']);
            Route::get('/{customer}', [CustomerController::class, 'show']);
            Route::put('/{customer}', [CustomerController::class, 'update']);
            Route::delete('/{customer}', [CustomerController::class, 'destroy']);
            Route::get('/statistics', [CustomerController::class, 'statistics']);
            Route::post('/{customer}/notes', [CustomerController::class, 'addNote']);
            Route::get('/{customer}/notes', [CustomerController::class, 'getNotes']);
            Route::post('/import', [CustomerController::class, 'import']);
            Route::get('/export', [CustomerController::class, 'export']);
        });

        Route::prefix('{company}/products')->group(function () {
            Route::get('/', [ProductController::class, 'index']);
            Route::post('/', [ProductController::class, 'store']);
            Route::get('/{product}', [ProductController::class, 'show']);
            Route::put('/{product}', [ProductController::class, 'update']);
            Route::delete('/{product}', [ProductController::class, 'destroy']);
            Route::post('/{product}/stock/adjust', [ProductController::class, 'adjustStock']);
            Route::get('/statistics', [ProductController::class, 'statistics']);
            Route::post('/import', [ProductController::class, 'import']);
            Route::get('/export', [ProductController::class, 'export']);
            Route::get('/{product}/price-history', [ProductController::class, 'priceHistory']);
        });

        Route::prefix('{company}/categories')->group(function () {
            Route::get('/', [CategoryController::class, 'index']);
            Route::post('/', [CategoryController::class, 'store']);
            Route::get('/{category}', [CategoryController::class, 'show']);
            Route::put('/{category}', [CategoryController::class, 'update']);
            Route::delete('/{category}', [CategoryController::class, 'destroy']);
        });

        Route::prefix('{company}/invoices')->group(function () {
            Route::get('/', [InvoiceController::class, 'index']);
            Route::post('/', [InvoiceController::class, 'store']);
            Route::get('/{invoice}', [InvoiceController::class, 'show']);
            Route::put('/{invoice}', [InvoiceController::class, 'update']);
            Route::delete('/{invoice}', [InvoiceController::class, 'destroy']);
            Route::post('/{invoice}/status', [InvoiceController::class, 'updateStatus']);
            Route::post('/{invoice}/payments', [InvoiceController::class, 'addPayment']);
            Route::get('/{invoice}/pdf', [InvoiceController::class, 'generatePdf']);
            Route::get('/statistics', [InvoiceController::class, 'statistics']);
            Route::post('/import', [InvoiceController::class, 'import']);
            Route::get('/export', [InvoiceController::class, 'export']);
        });

        Route::prefix('{company}/roles')->group(function () {
            Route::get('/', [RoleController::class, 'index']);
            Route::post('/', [RoleController::class, 'store']);
            Route::get('/{role}', [RoleController::class, 'show']);
            Route::put('/{role}', [RoleController::class, 'update']);
            Route::delete('/{role}', [RoleController::class, 'destroy']);
        });

        Route::prefix('{company}/invitations')->group(function () {
            Route::get('/', [InvitationController::class, 'index']);
            Route::post('/', [InvitationController::class, 'invite']);
            Route::delete('/{invitation}', [InvitationController::class, 'destroy']);
        });
    });
});



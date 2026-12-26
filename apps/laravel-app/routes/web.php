<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\TenancyController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (! auth()->check()) {
        return redirect('/login');
    }

    return in_array(auth()->user()->role, ['owner', 'staff'], true)
        ? redirect('/dashboard')
        : redirect('/tenant/invoices');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'role:owner,staff'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/rooms', [RoomController::class, 'index'])->name('rooms.index');
    Route::post('/rooms', [RoomController::class, 'store'])->name('rooms.store');
    Route::patch('/rooms/{room}/status', [RoomController::class, 'updateStatus'])->name('rooms.status');

    Route::post('/tenancies', [TenancyController::class, 'store'])->name('tenancies.store');
    Route::patch('/tenancies/{tenancy}/checkout', [TenancyController::class, 'checkout'])->name('tenancies.checkout');

    Route::post('/payments/{payment}/verify', [PaymentController::class, 'verify'])->name('payments.verify');
    Route::post('/expenses', [ExpenseController::class, 'store'])->name('expenses.store');
});

Route::middleware(['auth', 'role:owner'])->group(function () {
    Route::get('/reports/export.csv', [DashboardController::class, 'exportCsv'])->name('reports.export.csv');
});

Route::post('/internal/notifications/webhook', function (Request $request) {
    $secret = (string) env('INTERNAL_WEBHOOK_SECRET', '');
    $signature = (string) $request->header('X-Kost-Signature', '');
    $timestamp = (string) $request->header('X-Kost-Timestamp', '');

    if ($secret === '' || $signature === '' || $timestamp === '') {
        return response()->json(['message' => 'Unauthorized'], 401);
    }

    if (abs(time() - (int) $timestamp) > 300) {
        return response()->json(['message' => 'Expired timestamp'], 401);
    }

    $expected = hash_hmac('sha256', $timestamp . '.' . $request->getContent(), $secret);
    if (! hash_equals($expected, $signature)) {
        return response()->json(['message' => 'Invalid signature'], 401);
    }

    return response()->json(['ok' => true]);
});

Route::middleware(['auth', 'role:tenant'])->group(function () {
    Route::get('/tenant/invoices', [PaymentController::class, 'tenantInvoices'])->name('tenant.invoices');
    Route::post('/tenant/invoices/{invoice}/pay', [PaymentController::class, 'submitProof'])->name('tenant.invoices.pay');
});
<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\SettingController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    Route::resource('clientes', ClientController::class)
        ->names('clients')
        ->parameters(['clientes' => 'client']);

    Route::get('/comprobantes/siguiente-control', [InvoiceController::class, 'nextControlNumber'])
        ->name('invoices.next-control');

    Route::resource('comprobantes', InvoiceController::class)
        ->names('invoices')
        ->parameters(['comprobantes' => 'invoice']);

    Route::patch('/comprobantes/{invoice}/estado', [InvoiceController::class, 'updateStatus'])
        ->name('invoices.status');

    Route::post('/comprobantes/{invoice}/transmitir', [InvoiceController::class, 'transmit'])
        ->name('invoices.transmit');

    Route::post('/comprobantes/{invoice}/consultar-mh', [InvoiceController::class, 'consultMh'])
        ->name('invoices.consult-mh');

    Route::post('/comprobantes/{invoice}/enviar-correo', [InvoiceController::class, 'sendEmail'])
        ->name('invoices.send-email');

    Route::get('/comprobantes/{invoice}/pdf', [InvoiceController::class, 'pdf'])
        ->name('invoices.pdf');

    Route::get('/comprobantes/{invoice}/json', [InvoiceController::class, 'json'])
        ->name('invoices.json');

    Route::get('/configuracion', [SettingController::class, 'edit'])->name('settings.edit');
    Route::put('/configuracion', [SettingController::class, 'update'])->name('settings.update');
    Route::post('/configuracion/probar-hacienda', [SettingController::class, 'testMh'])->name('settings.test-mh');
    Route::put('/configuracion/password', [SettingController::class, 'updatePassword'])->name('settings.password');
});

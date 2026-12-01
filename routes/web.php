<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\RestockController;
use App\Http\Controllers\UserController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    // Master Data: Kategori (Admin & Manager)
    Route::resource('categories', \App\Http\Controllers\CategoryController::class)
        ->except(['show'])
        ->middleware('role:admin|manager');
    // Master Data: Produk (Admin & Manager)
    Route::resource('products', ProductController::class)
        ->middleware('role:admin|manager');
    // Modul Transaksi (Admin, Manager, Staff)
    Route::resource('transactions', TransactionController::class)
        ->middleware('role:admin|manager|staff');
    // Restock (Admin, Manager & Supplier)
    Route::resource('restocks', RestockController::class)
        ->only(['index', 'create', 'store', 'show', 'update'])
        ->middleware('role:admin|manager|supplier');
    // Manajemen User (Hanya Admin)
    Route::resource('users', UserController::class)
        ->except(['show'])
        ->middleware('role:admin');
});

require __DIR__ . '/auth.php';

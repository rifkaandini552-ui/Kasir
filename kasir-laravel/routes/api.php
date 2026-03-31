<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\KategoriController;
use App\Http\Controllers\ProdukController;
use App\Http\Controllers\TransaksiController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\AuthController; // <--- TAMBAHAN

// Login pakai AuthController (email)
Route::post('/login', [AuthController::class, 'login']);

// Register kasir dari halaman login (pakai AdminController@store)
Route::post('/register-kasir', [AdminController::class, 'store']);

// Forgot / Reset Password Kasir (Sekarang jadi 4 step dengan OTP)
Route::post('/forgot-password', [AdminController::class, 'forgotPassword']);              
Route::post('/verify-otp', [AdminController::class, 'verifyOtp']); // <--- TAMBAHKAN BARIS INI
Route::post('/reset-password-request', [AdminController::class, 'resetPasswordRequest']);

// ✅ TAMBAHAN: Super Admin bisa reset langsung tanpa approval
Route::post('/reset-password-direct', [AdminController::class, 'resetPasswordDirect']);

Route::post('/admin/{id}/approve-password', [AdminController::class, 'approvePasswordReset']); 
Route::post('/admin/{id}/reject-password', [AdminController::class, 'rejectPasswordReset']);   

// Admin routes
Route::get('/admin', [AdminController::class, 'index']);
Route::get('/admin/stats', [AdminController::class, 'stats']);
Route::get('/admin/pending', [AdminController::class, 'pending']);
Route::post('/admin', [AdminController::class, 'store']);
Route::put('/admin/{id}', [AdminController::class, 'update']);
Route::delete('/admin/{id}', [AdminController::class, 'destroy']);
Route::post('/admin/{id}/approve', [AdminController::class, 'approve']);
Route::post('/admin/{id}/block', [AdminController::class, 'block']);
Route::post('/admin/{id}/unblock', [AdminController::class, 'unblock']);

// Login attempts & blocked users routes
Route::post('/admin/unblock-user/{id}', [AdminController::class, 'unblockUser']);
Route::get('/admin/blocked-users', [AdminController::class, 'getBlockedUsers']);

// Profile routes
Route::get('/admin/profile/{id}', [AdminController::class, 'getProfile']);
Route::put('/admin/profile/{id}', [AdminController::class, 'updateProfile']);

// Profile approval routes
Route::post('/admin/profile/{id}/request-edit', [AdminController::class, 'requestProfileEdit']);
Route::post('/admin/profile/{id}/approve-edit', [AdminController::class, 'approveProfileEdit']);
Route::post('/admin/profile/{id}/reject-edit', [AdminController::class, 'rejectProfileEdit']);
Route::get('/admin/profile-edit/pending', [AdminController::class, 'listPendingProfileEdits']);

// Kategori routes
Route::get('/kategori', [KategoriController::class, 'index']);
Route::post('/kategori', [KategoriController::class, 'store']);
Route::get('/kategori/{id}', [KategoriController::class, 'show']);
Route::put('/kategori/{id}', [KategoriController::class, 'update']);
Route::post('/kategori/{id}', [KategoriController::class, 'update']);
Route::delete('/kategori/{id}', [KategoriController::class, 'destroy']);

// Pastikan letaknya di ATAS route /produk/{id} agar kata "barcode" tidak terbaca sebagai ID
Route::get('/produk/barcode/{barcode}', [ProdukController::class, 'findByBarcode']);

// Produk routes
Route::get('/produk', [ProdukController::class, 'index']);
Route::post('/produk', [ProdukController::class, 'store']);
Route::get('/produk/{id}', [ProdukController::class, 'show']);
Route::put('/produk/{id}', [ProdukController::class, 'update']);
Route::post('/produk/{id}', [ProdukController::class, 'update']);
Route::delete('/produk/{id}', [ProdukController::class, 'destroy']);

// Transaksi routes
Route::get('/transaksi', [TransaksiController::class, 'index']);
Route::post('/transaksi', [TransaksiController::class, 'store']);
Route::get('/transaksi/{id}', [TransaksiController::class, 'show']);
Route::delete('/transaksi/{id}', [TransaksiController::class, 'destroy']);

// Laporan routes 
Route::get('/laporan', [LaporanController::class, 'index']);
Route::get('/laporan/export', [LaporanController::class, 'export']);

// Barcode scan route
Route::get('/produk/barcode/{barcode}', [ProdukController::class, 'findByBarcode']);

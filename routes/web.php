<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PetugasController;
use App\Http\Controllers\PenyewaController;
use App\Http\Controllers\AdminController;

// Auth (Login & Daftar Akun Penyewa)
Route::get('/', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->name('register.post');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Role: Penyewa
Route::middleware(['auth', 'role:penyewa'])->prefix('penyewa')->name('penyewa.')->group(function () {
    Route::get('/jadwal', [PenyewaController::class, 'jadwal'])->name('jadwal');
    Route::get('/booking/buat', [PenyewaController::class, 'createBooking'])->name('booking.create');
    Route::post('/booking/store', [PenyewaController::class, 'storeBooking'])->name('booking.store');
    Route::get('/riwayat', [PenyewaController::class, 'riwayat'])->name('riwayat');
    Route::post('/booking/{id}/batal', [PenyewaController::class, 'batalBooking'])->name('booking.batal');
    Route::get('/booking/{id}/bukti', [PenyewaController::class, 'buktiBooking'])->name('booking.bukti');
});

// Role: Petugas
Route::middleware(['auth', 'role:petugas'])->prefix('petugas')->name('petugas.')->group(function () {
    Route::get('/jadwal', [PetugasController::class, 'jadwal'])->name('jadwal');
    Route::get('/booking', [PetugasController::class, 'daftarBooking'])->name('booking.index');
    Route::post('/booking/{id}/konfirmasi', [PetugasController::class, 'konfirmasiBayar'])->name('booking.konfirmasi');
    Route::post('/booking/{id}/selesai', [PetugasController::class, 'tandaiSelesai'])->name('booking.selesai');
    Route::post('/booking/{id}/batal', [PetugasController::class, 'batalBooking'])->name('booking.batal');
    Route::get('/booking/buat', [PetugasController::class, 'createBooking'])->name('booking.create');
    Route::post('/booking/store', [PetugasController::class, 'storeBooking'])->name('booking.store');
    Route::get('/booking/{id}/bukti', [PetugasController::class, 'buktiBooking'])->name('booking.bukti');
});

// Role: Admin
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/lapangan', [AdminController::class, 'lapangan'])->name('lapangan');
    Route::post('/lapangan/store', [AdminController::class, 'storeLapangan'])->name('lapangan.store');
    Route::post('/lapangan/{id}/update', [AdminController::class, 'updateLapangan'])->name('lapangan.update');

    Route::post('/jenis/store', [AdminController::class, 'storeJenis'])->name('jenis.store');
    Route::post('/jenis/{id}/update', [AdminController::class, 'updateJenis'])->name('jenis.update');
    Route::post('/jenis/{id}/delete', [AdminController::class, 'deleteJenis'])->name('jenis.delete');

    Route::get('/users', [AdminController::class, 'users'])->name('users');
    Route::post('/users/store', [AdminController::class, 'storeUser'])->name('users.store');
    Route::post('/users/{id}/update', [AdminController::class, 'updateUser'])->name('users.update');

    Route::get('/rekap', [AdminController::class, 'rekap'])->name('rekap');
    Route::get('/rekap/export-pdf', [AdminController::class, 'exportRekapPdf'])->name('rekap.export.pdf');

    Route::get('/audit-log', [AdminController::class, 'auditLog'])->name('audit');
    Route::get('/audit-log/export-pdf', [AdminController::class, 'exportAuditPdf'])->name('audit.export.pdf');
});
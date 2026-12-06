<?php

/**
 * [PAGE-DESCRIPTION] Definisi rute web Inertia.js untuk 8 halaman resmi KambingKu sesuai Bab 5.0 MASTER_PROJECT_DOCUMENT-v2.md.
 * [CTRL+F ANCHOR] ROUTES-WEB-8-PAGES
 * [IMAGE-PLACEHOLDER] Aset gambar statis disajikan langsung melalui folder public/images/.
 */

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\JadwalController;
use App\Http\Controllers\KesehatanController;
use App\Http\Controllers\MutasiController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SusuController;
use App\Http\Controllers\TernakController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Auth::check()
        ? redirect('/dashboard')
        : redirect('/login');
});

// Halaman 1: Login Autentikasi (+ Google OAuth Whitelist Goate Farm)
Route::get('/login', [LoginController::class, 'create'])->name('login');
Route::post('/login', [LoginController::class, 'store'])->name('login.store');
Route::post('/login/google', [LoginController::class, 'googleWhitelistLogin'])->name('login.google');
Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

// Halaman 2 - 8: Area Terautentikasi (Mas Dwi & Bu Hesti)
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/ternak', [TernakController::class, 'index'])->name('ternak.index');
    Route::get('/ternak/create', [MutasiController::class, 'create'])->name('ternak.create');
    Route::post('/ternak/mutasi', [MutasiController::class, 'store'])->name('ternak.mutasi.store');
    Route::delete('/ternak/bulk', [TernakController::class, 'bulkDestroy'])->name('ternak.bulk-destroy');
    Route::get('/ternak/{id}', [TernakController::class, 'show'])->whereNumber('id')->name('ternak.show');
    Route::match(['put', 'patch'], '/ternak/{id}', [TernakController::class, 'update'])->whereNumber('id')->name('ternak.update');
    Route::delete('/ternak/{id}', [TernakController::class, 'destroy'])->whereNumber('id')->name('ternak.destroy');
    Route::get('/susu', [SusuController::class, 'index'])->name('susu.index');
    Route::post('/susu', [SusuController::class, 'store'])->name('susu.store');
    Route::match(['put', 'patch'], '/susu/{id}', [SusuController::class, 'update'])->whereNumber('id')->name('susu.update');
    Route::delete('/susu/{id}', [SusuController::class, 'destroy'])->whereNumber('id')->name('susu.destroy');
    Route::post('/susu/pakan', [SusuController::class, 'updateFeedStock'])->name('susu.pakan.update');
    Route::get('/kesehatan', [KesehatanController::class, 'index'])->name('kesehatan.index');
    Route::post('/kesehatan', [KesehatanController::class, 'store'])->name('kesehatan.store');
    Route::match(['put', 'patch'], '/kesehatan/{id}', [KesehatanController::class, 'update'])->whereNumber('id')->name('kesehatan.update');
    Route::delete('/kesehatan/{id}', [KesehatanController::class, 'destroy'])->whereNumber('id')->name('kesehatan.destroy');
    Route::get('/jadwal', [JadwalController::class, 'index'])->name('jadwal.index');
    Route::post('/jadwal', [JadwalController::class, 'store'])->name('jadwal.store');
    Route::patch('/jadwal/{id}/toggle', [JadwalController::class, 'toggle'])->whereNumber('id')->name('jadwal.toggle');
    Route::delete('/jadwal/{id}', [JadwalController::class, 'destroy'])->whereNumber('id')->name('jadwal.destroy');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::match(['post', 'patch'], '/profile', [ProfileController::class, 'update'])->name('profile.update');
});

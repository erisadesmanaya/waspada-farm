<?php

use App\Http\Controllers\FarmController as Farm;
use Illuminate\Support\Facades\Route;

Route::get('/', [Farm::class, 'catalog']);
Route::get('/katalog', [Farm::class, 'catalog']);
Route::view('/masuk', 'auth.login', ['driverLogin' => false])->name('login');
Route::view('/driver/masuk', 'auth.login', ['driverLogin' => true]);
Route::post('/masuk', [Farm::class, 'login'])->middleware('throttle:10,1');
Route::view('/daftar', 'auth.register')->name('register');
Route::post('/daftar', [Farm::class, 'register'])->middleware('throttle:8,1');

Route::middleware('auth')->group(function () {
    Route::post('/keluar', [Farm::class, 'logout']);
    Route::get('/panel', [Farm::class, 'panel']);
    Route::get('/buyer/dashboard', [Farm::class, 'buyerDashboard']);
    Route::get('/driver/dashboard', [Farm::class, 'driverDashboard']);
    Route::get('/ajukan', [Farm::class, 'application']);
    Route::post('/ajukan', [Farm::class, 'submit']);
    Route::get('/pesanan', [Farm::class, 'buyerOrders']);
    Route::get('/pesanan/{id}', [Farm::class, 'detail'])->whereNumber('id');
    Route::get('/pesanan/{id}/bukti', [Farm::class, 'proof'])->whereNumber('id');
    Route::post('/pesanan/{id}/terima', [Farm::class, 'confirmReceipt'])->whereNumber('id');
    Route::post('/pesanan/{id}/bayar-demo', [Farm::class, 'payDemo'])->whereNumber('id');
    Route::get('/owner/{page}', [Farm::class, 'owner'])->whereIn('page', ['dashboard', 'stok', 'pengajuan', 'penjualan', 'pengiriman', 'setoran']);
    Route::post('/owner/pengajuan/{id}', [Farm::class, 'decide'])->whereNumber('id');
    Route::post('/owner/pengiriman/{id}', [Farm::class, 'schedule'])->whereNumber('id');
    Route::post('/owner/serah/{id}', [Farm::class, 'ownerHandover'])->whereNumber('id');
    Route::post('/owner/penjualan', [Farm::class, 'direct']);
    Route::post('/owner/kategori/{id?}', [Farm::class, 'category'])->whereNumber('id');
    Route::post('/owner/stok', [Farm::class, 'stock']);
    Route::post('/owner/setoran/{id}', [Farm::class, 'confirmDeposit'])->whereNumber('id');
    Route::get('/driver/tugas', [Farm::class, 'driver']);
    Route::post('/driver/tugas/{id}', [Farm::class, 'delivery'])->whereNumber('id');
    Route::get('/driver/setoran', [Farm::class, 'driverCash']);
    Route::post('/driver/setoran/{id}', [Farm::class, 'deposit'])->whereNumber('id');
});

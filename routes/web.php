<?php

use App\Http\Controllers\DemoLoginController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\RegisterController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PageController::class, 'home'])->name('home');
Route::view('/photo-credits', 'credits')->name('credits');
Route::view('/how-it-works', 'how')->name('how');
Route::view('/fees', 'fees')->name('fees');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);
    Route::get('/register', [RegisterController::class, 'show'])->name('register');
    Route::post('/register', [RegisterController::class, 'store']);
});

Route::post('/demo-login/{role}', DemoLoginController::class)->name('demo.login');
Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

Route::get('/trace/{code}', [PageController::class, 'trace'])->name('trace');
Route::get('/complaints/{complaint}/photo', [PageController::class, 'photo'])->middleware('auth')->name('complaint.photo');
Route::get('/buyer/orders/{order}/invoice', [PageController::class, 'invoice'])->middleware(['auth', 'role:buyer'])->name('buyer.invoice');

foreach (['farm' => 'today', 'buyer' => 'shop', 'logistics' => 'run', 'admin' => 'overview'] as $role => $home) {
    Route::middleware(['auth', "role:$role"])->prefix($role)->name("$role.")->group(function () use ($home) {
        Route::get('/', [PageController::class, 'show'])->name($home);
        Route::get('/{page}', [PageController::class, 'show'])->name('page');
    });
}

<?php

use App\Http\Controllers\LoginController;
use App\Http\Controllers\RegistrationController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('register'));
Route::get('/register', [RegistrationController::class, 'show'])->name('register');
Route::post('/register', [RegistrationController::class, 'store']);
Route::get('/login', [LoginController::class, 'show'])->name('login');
Route::post('/login', [LoginController::class, 'store']);
Route::get('/dashboard', fn () => view('dashboard'))->middleware('auth')->name('dashboard');
Route::get('/build/assets/app.css', function () {
    $compiled = public_path('build/assets/app.css');
    $path = file_exists($compiled) ? $compiled : resource_path('css/app.css');

    return response()->file($path, ['Content-Type' => 'text/css; charset=UTF-8']);
});
Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

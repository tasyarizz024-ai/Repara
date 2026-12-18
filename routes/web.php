<?php

declare(strict_types=1);

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;

Route::view('/', 'public.home')->name('home');

Route::view('/login', 'auth.login')->name('login');
Route::view('/register', 'auth.register')->name('register');
Route::view('/two-factor', 'auth.two-factor')->name('two-factor');
Route::view('/forgot-password', 'auth.forgot-password')->name('password.request');
Route::view('/reset-password', 'auth.reset-password')->name('password.reset');

// Rute stub khusus sesi tampilan (tanpa logika autentikasi)
Route::post('/login', fn (): RedirectResponse => redirect()->back()->with('status', 'Belum diimplementasikan (BACKLOG #03)'))->name('login.attempt');
Route::post('/register', fn (): RedirectResponse => redirect()->back()->with('status', 'Belum diimplementasikan (BACKLOG #01)'))->name('register.store');
Route::post('/two-factor', fn (): RedirectResponse => redirect()->back()->with('status', 'Belum diimplementasikan (BACKLOG #10)'))->name('two-factor.verify');
Route::post('/forgot-password', fn (): RedirectResponse => redirect()->back()->with('status', 'Belum diimplementasikan (BACKLOG #07)'))->name('password.email');
Route::post('/reset-password', fn (): RedirectResponse => redirect()->back()->with('status', 'Belum diimplementasikan (BACKLOG #07)'))->name('password.update');

if (app()->isLocal()) {
    Route::view('/demo/pelanggan', 'demo.customer-dashboard')->name('demo.customer');
    Route::view('/demo/mitra', 'demo.partner-dashboard')->name('demo.partner');
    Route::view('/demo/admin', 'demo.admin-dashboard')->name('demo.admin');
    Route::view('/ui-kit', 'ui-kit')->name('ui-kit');
}

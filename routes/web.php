<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Studios\StudioController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Home')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::get('studios/create', [StudioController::class, 'create'])->name('studios.create');
    Route::post('studios', [StudioController::class, 'store'])->name('studios.store');
});

require __DIR__.'/settings.php';

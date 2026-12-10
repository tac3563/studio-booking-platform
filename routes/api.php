<?php

use App\Http\Controllers\Api\StudioSessionController;
use Illuminate\Support\Facades\Route;

Route::get('studios/{studio}/sessions', [StudioSessionController::class, 'index'])->name('api.studios.sessions.index');

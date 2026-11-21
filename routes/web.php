<?php

declare(strict_types=1);

use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])
    ->defaults('locale', 'ar')
    ->name('public.home.ar');

Route::get('/en', [HomeController::class, 'index'])
    ->defaults('locale', 'en')
    ->name('public.home.en');

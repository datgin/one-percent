<?php

use App\Http\Controllers\ArticleController;
use App\Http\Controllers\DistributorController;
use App\Http\Controllers\StatisticalController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/



Route::get('distributors/sales', [DistributorController::class, 'index'])->name('distributors.index');
Route::get('statisticals', [StatisticalController::class, 'index'])->name('statisticals.index');

Route::get('extract', [ArticleController::class, 'extract']);

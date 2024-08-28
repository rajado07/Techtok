<?php

use App\Http\Controllers\RoutingController;
use Illuminate\Support\Facades\Route;

require __DIR__ . '/auth.php';

Route::group(['prefix' => '/', 'middleware' => ['auth', 'dynamic.permission']], function () {
// Route::group(['prefix' => '/', 'middleware' => ['auth']], function () {
    Route::get('', [RoutingController::class, 'index'])->middleware('permission:access index')->name('root');
    Route::get('/home', fn() => view('index'))->middleware('permission:access home')->name('home');
    Route::get('{first}/{second}/{third}', [RoutingController::class, 'thirdLevel'])->name('third');
    Route::get('{first}/{second}', [RoutingController::class, 'secondLevel'])->name('second');
    Route::get('{any}', [RoutingController::class, 'root'])->middleware('permission:access any')->name('any');
});

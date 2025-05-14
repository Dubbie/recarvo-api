<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\ListingController;
use App\Http\Controllers\ReferenceDataController;
use App\Http\Controllers\UserListingController;
use Illuminate\Support\Facades\Route;

Route::get('/listings/count', [ListingController::class, 'count'])
    ->name('listings.count');
Route::apiResource('listings', ListingController::class);

Route::prefix('auth')->name('auth.')->group(function () {
    Route::post('/register', [AuthController::class, 'register'])->name('register');
    Route::post('/login', [AuthController::class, 'login'])->name('login');
    Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum')->name('logout');
    Route::get('/user', [AuthController::class, 'user'])->middleware('auth:sanctum')->name('user');
});

Route::delete('/listings/{listing}/images/{image}', [ListingController::class, 'destroyImage'])
    ->middleware('auth:sanctum')
    ->name('listings.images.destroy');

Route::prefix('reference')->name('reference.')->group(function () {
    Route::get('/brands', [ReferenceDataController::class, 'brands'])->name('brands');
    Route::get('/car-models', [ReferenceDataController::class, 'carModels'])->name('car-models');
    Route::get('/fuel-types', [ReferenceDataController::class, 'fuelTypes'])->name('fuel-types');
    Route::get('/transmissions', [ReferenceDataController::class, 'transmissions'])->name('transmissions');
    Route::get('/body-types', [ReferenceDataController::class, 'bodyTypes'])->name('body-types');
    Route::get('/drive-types', [ReferenceDataController::class, 'driveTypes'])->name('drive-types');
    Route::get('/colors', [ReferenceDataController::class, 'colors'])->name('colors');
    Route::get('/feature-definitions', [ReferenceDataController::class, 'featureDefinitions'])->name('feature-definitions');
    Route::get('/all-filters', [ReferenceDataController::class, 'allFilters'])->name('all-filters'); // Consolidated
});

Route::middleware('auth:sanctum')->prefix('me')->name('me.')->group(function () {
    Route::get('/listings', [UserListingController::class, 'index'])->name('listings.index');
    Route::patch('/listings/{listing}/mark-sold', [UserListingController::class, 'markAsSold'])->name('listings.mark-sold');
});

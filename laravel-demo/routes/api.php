<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CollectionController;
use App\Http\Controllers\Creator\MediaController as CreatorMediaController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| PUBLIC: bisa diakses tanpa token
|--------------------------------------------------------------------------
*/
Route::post('auth/register', [AuthController::class, 'register']);
Route::post('auth/login', [AuthController::class, 'login']);

// parameters() dipakai karena Laravel menganggap "media" jamak dari "medium".
Route::apiResource('media', MediaController::class)
    ->only(['index', 'show'])
    ->parameters(['media' => 'media']);

/*
|--------------------------------------------------------------------------
| PROTECTED: wajib token JWT (401 bila tidak ada / tidak valid)
|--------------------------------------------------------------------------
*/
Route::middleware('auth:api')->group(function () {
    Route::get('auth/me', [AuthController::class, 'me']);
    Route::post('auth/logout', [AuthController::class, 'logout']);

    // Hanya pemilik akun yang boleh (403 untuk akun orang lain)
    Route::middleware('can:access-account,user')->group(function () {
        Route::get('users/{user}', [UserController::class, 'show']);
        Route::get('users/{user}/collection', [CollectionController::class, 'index']);
        Route::post('users/{user}/collection', [CollectionController::class, 'store']);
        Route::delete('users/{user}/collection/{media}', [CollectionController::class, 'destroy']);
    });

    /*
    | KHUSUS CREATOR (403 untuk role user)
    */
    Route::middleware('role:creator')->group(function () {
        Route::get('users', [UserController::class, 'index']);

        // Creator Studio: CRUD konten
        Route::prefix('creator')->name('creator.')->group(function () {
            Route::apiResource('media', CreatorMediaController::class)
                ->parameters(['media' => 'media']);
        });
    });
});

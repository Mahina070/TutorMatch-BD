<?php

use App\Http\Controllers\Admin;
use App\Http\Middleware\EnsureAdmin;
use Illuminate\Support\Facades\Route;

// Public site (the team's UI)
Route::view('/', 'app');

// Admin area: http://127.0.0.1:8000/admin
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('login', [Admin\AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [Admin\AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.submit');

    Route::middleware(EnsureAdmin::class)->group(function () {
        Route::post('logout', [Admin\AuthController::class, 'logout'])->name('logout');
        Route::get('/', Admin\DashboardController::class)->name('dashboard');

        Route::get('tutors', [Admin\TutorController::class, 'index'])->name('tutors.index');
        Route::get('tutors/{profile}', [Admin\TutorController::class, 'show'])->name('tutors.show');
        Route::post('tutors/{profile}/approve', [Admin\TutorController::class, 'approve'])->name('tutors.approve');
        Route::post('tutors/{profile}/reject', [Admin\TutorController::class, 'reject'])->name('tutors.reject');

        Route::get('users', [Admin\UserController::class, 'index'])->name('users.index');
        Route::post('users/{user}/suspend', [Admin\UserController::class, 'suspend'])->name('users.suspend');
        Route::post('users/{user}/reactivate', [Admin\UserController::class, 'reactivate'])->name('users.reactivate');

        Route::get('posts', [Admin\PostController::class, 'index'])->name('posts.index');
        Route::post('posts/{post}/close', [Admin\PostController::class, 'close'])->name('posts.close');
        Route::post('posts/{post}/remove', [Admin\PostController::class, 'remove'])->name('posts.remove');

        Route::get('reviews', [Admin\ReviewController::class, 'index'])->name('reviews.index');
        Route::post('reviews/{review}/approve', [Admin\ReviewController::class, 'approve'])->name('reviews.approve');
        Route::post('reviews/{review}/hide', [Admin\ReviewController::class, 'hide'])->name('reviews.hide');

        Route::get('catalog/{type}', [Admin\CatalogController::class, 'index'])->where('type', 'subjects|areas')->name('catalog.index');
        Route::post('catalog/{type}', [Admin\CatalogController::class, 'store'])->where('type', 'subjects|areas')->name('catalog.store');
        Route::delete('catalog/{type}/{id}', [Admin\CatalogController::class, 'destroy'])->where('type', 'subjects|areas')->whereNumber('id')->name('catalog.destroy');
    });
});

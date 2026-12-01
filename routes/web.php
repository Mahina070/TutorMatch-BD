<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Api;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Route;

// Public site (the team's UI)
Route::view('/', 'app');

/*
|--------------------------------------------------------------------------
| JSON API used by public/js/app.js (same site, so the normal login session
| and CSRF token are used; no extra token package is needed)
|--------------------------------------------------------------------------
*/
Route::prefix('api')->group(function () {
    // Anyone
    Route::get('meta', [Api\PublicController::class, 'meta']);
    Route::get('tutors', [Api\PublicController::class, 'tutors']);
    Route::get('tutors/{id}', [Api\PublicController::class, 'showTutor'])->whereNumber('id');
    Route::post('match', [Api\PublicController::class, 'match'])->middleware('throttle:120,1');

    // Accounts
    Route::get('me', [Api\AuthController::class, 'me']);
    Route::post('register', [Api\AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::post('login', [Api\AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::post('logout', [Api\AuthController::class, 'logout']);

    // Students / parents
    Route::middleware(EnsureRole::class . ':student')->group(function () {
        Route::put('requirement', [Api\StudentController::class, 'saveRequirement']);
        Route::post('tutors/{id}/request', [Api\StudentController::class, 'requestTutor'])->whereNumber('id');
        Route::post('applications/{application}/review', [Api\ApplicationController::class, 'review'])->whereNumber('application');
    });

    // Tutors
    Route::middleware(EnsureRole::class . ':tutor')->group(function () {
        Route::put('profile', [Api\TutorController::class, 'updateProfile']);
        Route::post('profile/submit', [Api\TutorController::class, 'submit']);
        Route::get('posts', [Api\TutorController::class, 'posts']);
        Route::get('reviews', [Api\ApplicationController::class, 'tutorReviews']);
        Route::post('posts/{id}/apply', [Api\TutorController::class, 'apply'])->whereNumber('id');
    });

    // Both
    Route::middleware(EnsureRole::class . ':student,tutor')->group(function () {
        Route::get('applications', [Api\ApplicationController::class, 'index']);
        Route::post('applications/{application}/respond', [Api\ApplicationController::class, 'respond'])->whereNumber('application');
        Route::post('notifications/read', [Api\NotificationController::class, 'markRead']);
    });
});

/*
|--------------------------------------------------------------------------
| Admin area: http://127.0.0.1:8000/admin
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('login', [Admin\AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [Admin\AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.submit');

    Route::middleware(EnsureAdmin::class)->group(function () {
        Route::post('logout', [Admin\AuthController::class, 'logout'])->name('logout');
        Route::get('/', Admin\DashboardController::class)->name('dashboard');

        Route::get('verifications', [Admin\AccountVerificationController::class, 'index'])->name('verifications.index');
        Route::get('verifications/{verification}', [Admin\AccountVerificationController::class, 'show'])->name('verifications.show');
        Route::get('verifications/{verification}/documents/{document}', [Admin\AccountVerificationController::class, 'document'])->name('verifications.document');
        Route::post('verifications/{verification}/approve', [Admin\AccountVerificationController::class, 'approve'])->name('verifications.approve');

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

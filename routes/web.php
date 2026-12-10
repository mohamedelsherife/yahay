<?php

use App\Http\Controllers\Admin\CourseGroupController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\CountryApiController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\EnrollmentController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\StudentPortalController;
use App\Http\Controllers\UserApiController;
use Illuminate\Support\Facades\Route;

Route::get('/', [StudentController::class, 'index'])->name('students.index');
Route::get('/students', [StudentController::class, 'index']);

Route::get('/students/create', [StudentController::class, 'create'])
    ->name('students.create');

Route::post('/students', [StudentController::class, 'store'])
    ->name('students.store');
Route::delete('/students/{id}', [StudentController::class, 'destroy'])
    ->name('students.destroy');
Route::get('/students/{id}/edit', [StudentController::class, 'edit'])
    ->name('students.edit');
Route::put('/students/{id}', [StudentController::class, 'update'])
    ->name('students.update');
Route::resource('/courses', CourseController::class)->except(['show']);

Route::get('/admin/login', [AdminController::class, 'loginForm'])->name('admin.login');

Route::post('/admin/login', [AdminController::class, 'login'])->name('admin.login.submit');

Route::get('/admin/dashboard', [AdminController::class, 'dashboard'])->name('admin.dashboard');

Route::post('/admin/logout', [AdminController::class, 'logout'])->name('admin.logout');

// Admin: manage course groups and their lecture times
Route::middleware('admin')->prefix('admin/courses')->name('admin.courses.')->scopeBindings()->group(function () {
    Route::get('/', [CourseGroupController::class, 'index'])->name('index');
    Route::get('/{course}', [CourseGroupController::class, 'show'])->name('show');

    Route::post('/{course}/groups', [CourseGroupController::class, 'store'])->name('groups.store');
    Route::get('/{course}/groups/{group}/edit', [CourseGroupController::class, 'edit'])->name('groups.edit');
    Route::put('/{course}/groups/{group}', [CourseGroupController::class, 'update'])->name('groups.update');
    Route::delete('/{course}/groups/{group}', [CourseGroupController::class, 'destroy'])->name('groups.destroy');
});

Route::get('/enrollments', [EnrollmentController::class, 'index'])->name('enrollments.index');
Route::get('/enrollments/create', [EnrollmentController::class, 'create'])->name('enrollments.create');
Route::post('/enrollments', [EnrollmentController::class, 'store'])->name('enrollments.store');
Route::delete('/enrollments/{course}/students/{student}', [EnrollmentController::class, 'destroy'])->name('enrollments.destroy');

Route::get('/users-api', [UserApiController::class, 'index']);
Route::get('/countries-api', [CountryApiController::class, 'index'])->name('countries.index');

// Student portal: login and course registration
Route::prefix('student')->name('student.')->group(function () {
    Route::get('/login', [StudentPortalController::class, 'loginForm'])->name('login');
    Route::post('/login', [StudentPortalController::class, 'login'])->middleware('throttle:10,1')->name('login.submit');

    Route::middleware('student')->group(function () {
        Route::post('/logout', [StudentPortalController::class, 'logout'])->name('logout');
        Route::get('/courses', [StudentPortalController::class, 'courses'])->name('courses');
        Route::get('/courses/add', [StudentPortalController::class, 'addForm'])->name('courses.add');
        Route::post('/courses', [StudentPortalController::class, 'register'])->name('courses.register');
        Route::get('/courses/{course}/change', [StudentPortalController::class, 'changeGroupForm'])->name('courses.change');
        Route::put('/courses/{course}', [StudentPortalController::class, 'changeGroup'])->name('courses.change.submit');
        Route::delete('/courses/{course}', [StudentPortalController::class, 'drop'])->name('courses.drop');
    });
});

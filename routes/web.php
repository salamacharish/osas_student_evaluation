<?php

use App\Http\Controllers\Admin\ArchiveController;
use App\Http\Controllers\Admin\EvaluationPeriodController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\Auth\GoogleController;         
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EvaluationController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Public Routes
Route::inertia('/', 'welcome')->name('home');

// Authenticated Routes
Route::middleware(['auth', 'verified'])->group(function () {
    // Students must have a gender on file before using the evaluation features.
    Route::middleware('profile.complete')->group(function () {
        Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // Evaluations
        Route::resource('evaluations', EvaluationController::class);
    });

    // Admin-only management area
    Route::middleware('role:Admin')->group(function () {
        Route::resource('users', UserController::class)->except(['create', 'show', 'edit']);
        Route::prefix('admin')->name('admin.')->group(function () {
            Route::get('students', [UserManagementController::class, 'students'])->name('students');
            Route::get('staff', [UserManagementController::class, 'staff'])->name('staff');

            // Evaluation period (controls whether students may submit)
            Route::get('evaluation-period', [EvaluationPeriodController::class, 'edit'])->name('evaluation-period.edit');
            Route::put('evaluation-period', [EvaluationPeriodController::class, 'update'])->name('evaluation-period.update');

            // Role & permission management
            Route::resource('roles', RoleController::class)->only(['index', 'store', 'update', 'destroy']);
            Route::get('permissions', [RoleController::class, 'permissions'])->name('permissions.index');
            Route::post('permissions', [RoleController::class, 'storePermission'])->name('permissions.store');
            Route::delete('permissions/{permission}', [RoleController::class, 'destroyPermission'])->name('permissions.destroy');

            // Archive of soft-deleted records
            Route::prefix('archive')->name('archive.')->group(function () {
                Route::get('/', [ArchiveController::class, 'index'])->name('index');
                Route::patch('users/{user}/restore', [ArchiveController::class, 'restoreUser'])->withTrashed()->name('users.restore');
                Route::delete('users/{user}', [ArchiveController::class, 'forceDeleteUser'])->withTrashed()->name('users.destroy');
                Route::patch('evaluations/{evaluation}/restore', [ArchiveController::class, 'restoreEvaluation'])->withTrashed()->name('evaluations.restore');
                Route::delete('evaluations/{evaluation}', [ArchiveController::class, 'forceDeleteEvaluation'])->withTrashed()->name('evaluations.destroy');
            });
        });
    });

    // Profile
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.academic.update');

    // Reports
    Route::get('/reports', [ReportController::class, 'index'])
        ->middleware('permission:generate reports')
        ->name('reports.index');

    Route::get('/reports/demographics', [ReportController::class, 'demographics'])
        ->middleware('role:Admin')
        ->name('reports.demographics');

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
    Route::delete('/notifications', [NotificationController::class, 'destroyAll'])->name('notifications.destroy-all');
});

// GOOGLE OAUTH ROUTES (outside auth middleware — these need to be public)
Route::get('/auth/google', [GoogleController::class, 'redirect'])->name('google.redirect');
Route::get('/auth/google/callback', [GoogleController::class, 'callback'])->name('google.callback');

require __DIR__.'/settings.php';

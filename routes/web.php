<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Reports\ProductivityController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::get('reports/productivity', ProductivityController::class)->name('reports.productivity');

    Route::inertia('time', 'time-tracking')->name('time');
    Route::inertia('attendance', 'attendance')->name('attendance');
    Route::inertia('employees', 'employees')->name('employees');
    Route::inertia('projects', 'projects')->name('projects');
    Route::inertia('tasks', 'tasks')->name('tasks');
    Route::inertia('office', 'office')->name('office');
    Route::inertia('leave', 'leave')->name('leave');
    Route::inertia('reports/hours', 'reports/hours')->name('reports.hours');
    Route::inertia('reports/export', 'reports/export')->name('reports.export');
    Route::inertia('settings/workspace', 'coming-soon', ['title' => 'Workspace settings'])->name('settings.workspace');
    Route::inertia('settings/notifications', 'coming-soon', ['title' => 'Notification settings'])->name('settings.notifications');
    Route::inertia('settings/data', 'coming-soon', ['title' => 'Data settings'])->name('settings.data');

    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('dashboard', AdminDashboardController::class)->name('dashboard');
        Route::get('users', AdminUserController::class)->name('users.index');
    });
});

require __DIR__.'/settings.php';

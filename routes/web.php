<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\EmployeeController;
use App\Http\Controllers\Admin\AttendanceController;
use App\Http\Controllers\Admin\AttendanceImportExportController;
use App\Models\Attendance;
use Barryvdh\DomPDF\Facade\Pdf;



Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])
        ->name('login');

    Route::post('/login', [LoginController::class, 'login'])
        ->middleware('throttle:5,1')
        ->name('login.store');
});

Route::middleware('auth')->group(function () {

    Route::post('/logout', [LoginController::class, 'logout'])
        ->name('logout');

    Route::middleware('role:Admin')->group(function () {
        Route::get('/admin/dashboard', [DashboardController::class, 'admin'])
            ->name('admin.dashboard');
    });


    Route::middleware(['role:Admin'])->prefix('admin')->name('admin.')->group(function () {

        // User Management
        Route::get('/users', [UserController::class, 'index'])
            ->middleware('permission:users.view')
            ->name('users.index');

        Route::get('/users/create', [UserController::class, 'create'])
            ->middleware('permission:users.create')
            ->name('users.create');

        Route::post('/users', [UserController::class, 'store'])
            ->middleware('permission:users.create')
            ->name('users.store');

        Route::get('/users/{user}/edit', [UserController::class, 'edit'])
            ->middleware('permission:users.edit')
            ->name('users.edit');

        Route::put('/users/{user}', [UserController::class, 'update'])
            ->middleware('permission:users.edit')
            ->name('users.update');

        Route::delete('/users/{user}', [UserController::class, 'destroy'])
            ->middleware('permission:users.delete')
            ->name('users.destroy');

        Route::get('/users/data', [UserController::class, 'data'])
            ->middleware('permission:users.view')
            ->name('users.data');


        // Employee Management
        Route::get('/employees', [EmployeeController::class, 'index'])
            ->middleware('permission:employees.view')
            ->name('employees.index');

        Route::get('/employees/data', [EmployeeController::class, 'data'])
            ->middleware('permission:employees.view')
            ->name('employees.data');

        Route::get('/employees/create', [EmployeeController::class, 'create'])
            ->middleware('permission:employees.create')
            ->name('employees.create');

        Route::post('/employees', [EmployeeController::class, 'store'])
            ->middleware('permission:employees.create')
            ->name('employees.store');

        Route::get('/employees/{employee}/edit', [EmployeeController::class, 'edit'])
            ->middleware('permission:employees.edit')
            ->name('employees.edit');

        Route::put('/employees/{employee}', [EmployeeController::class, 'update'])
            ->middleware('permission:employees.edit')
            ->name('employees.update');

        Route::delete('/employees/{employee}', [EmployeeController::class, 'destroy'])
            ->middleware('permission:employees.delete')
            ->name('employees.destroy');
    });

    // Attendance Management
    Route::middleware('permission:attendance.view|attendance.create')
        ->prefix('admin/attendances')
        ->name('admin.attendances.')
        ->group(function () {

            Route::get('/', [AttendanceController::class, 'index'])
                ->middleware('permission:attendance.view')
                ->name('index');

            Route::get('/data', [AttendanceController::class, 'data'])
                ->middleware('permission:attendance.view')
                ->name('data');
            Route::get('/export/excel', [AttendanceImportExportController::class, 'exportExcel'])
                ->middleware('permission:attendance.view')
                ->name('export.excel');

            Route::get('/export/csv', [AttendanceImportExportController::class, 'exportCsv'])
                ->middleware('permission:attendance.view')
                ->name('export.csv');

            Route::post('/import', [AttendanceImportExportController::class, 'import'])
                ->middleware('permission:attendance.create')
                ->name('import');
            Route::get('/export/pdf', [AttendanceImportExportController::class, 'exportPdf'])
                ->middleware('permission:attendance.view')
                ->name('export.pdf');

            Route::post('/', [AttendanceController::class, 'store'])
                ->middleware('permission:attendance.create')
                ->name('store');

            Route::put('/{attendance}', [AttendanceController::class, 'update'])
                ->middleware('permission:attendance.create')
                ->name('update');
        });


    Route::middleware('role:Manager')->group(function () {
        Route::get('/manager/dashboard', [DashboardController::class, 'manager'])
            ->name('manager.dashboard');
    });
});

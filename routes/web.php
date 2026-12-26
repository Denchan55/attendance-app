<?php

use App\Http\Controllers\AdminApplicationController;
use App\Http\Controllers\AdminAttendanceController;
use App\Http\Controllers\AdminStaffController;
use App\Http\Controllers\ApplicationController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AttendanceRecordController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Http\Controllers\AuthenticatedSessionController;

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

Route::get('/', function () {
    return view('welcome');
});

Route::middleware('auth', 'verified')->group(function () {
    Route::get('/attendance', [AttendanceController::class, 'create']);
    Route::post('/attendance', [AttendanceController::class, 'store']);
    Route::get('/attendance/list', [AttendanceController::class, 'index']);
    Route::get('/attendance/report', [ReportController::class, 'index']);
    Route::get('/attendance/{id}', [AttendanceRecordController::class, 'show'])
        ->whereNumber('id');
    Route::post('/attendance/{id}', [AttendanceRecordController::class, 'store'])
        ->whereNumber('id');
    Route::get('/stamp_correction_request/list', [ApplicationController::class, 'index']);
    Route::get('/application/{id}', [ApplicationController::class, 'show'])
        ->whereNumber('id');

});

Route::get('/admin/login', function () {
    return view('admin.admin-login');
})->middleware('guest');

Route::post('/admin/login', [AuthenticatedSessionController::class, 'store'])
    ->middleware('guest');

Route::middleware(['auth', 'admin'])->group(function () {
    Route::get('/admin/attendance/list', [AdminAttendanceController::class, 'index']);
    Route::get('/admin/staff/list', [AdminStaffController::class, 'index']);
    Route::get('/admin/attendance/staff/{id}', [AdminStaffController::class, 'attendance'])->whereNumber('id');
    Route::post('/export', [AdminStaffController::class, 'export']);
    Route::get('/stamp_correction_request/approve/{id}', [AdminApplicationController::class, 'show'])->whereNumber('id');
    Route::post('/stamp_correction_request/approve/{id}', [AdminApplicationController::class, 'approve'])->whereNumber('id');
});

Route::post('/admin/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth');

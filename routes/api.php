<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\DesignationController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\LeaveTypeController;
use App\Http\Controllers\LeaveApplicationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExportController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// Public route: Login
Route::post('login', [AuthController::class, 'login']);

// Protected routes
Route::group([], function () {

    // Auth
    Route::post('logout', [AuthController::class, 'logout']);
    Route::get('me', [AuthController::class, 'me']);

    // Dashboard
    Route::get('dashboard/stats', [DashboardController::class, 'stats']);

    // Departments
    Route::apiResource('departments', DepartmentController::class)->parameters([
        'departments' => 'department:department_id',
    ]);

    // Designations
    Route::apiResource('designations', DesignationController::class)->parameters([
        'designations' => 'designation:designation_id',
    ]);

    // Employees
    Route::get('employees', [EmployeeController::class, 'index']);
    Route::post('employees', [EmployeeController::class, 'store']);
    Route::get('employees/{id}', [EmployeeController::class, 'show']);
    Route::post('employees/{id}', [EmployeeController::class, 'update']); // POST to support multipart form-data with photo
    Route::delete('employees/{id}', [EmployeeController::class, 'destroy']);
Route::get('employees_for_dropdown', [EmployeeController::class, 'dropdown']);

    // Attendance
    Route::get('attendance', [AttendanceController::class, 'index']);
    Route::get('attendance/status', [AttendanceController::class, 'status']);
    Route::post('attendance/check-in', [AttendanceController::class, 'checkIn']);
    Route::post('attendance/check-out', [AttendanceController::class, 'checkOut']);
    Route::post('attendance/mark', [AttendanceController::class, 'mark']);
    Route::post('attendance/bulk-mark', [AttendanceController::class, 'bulkMark']);
    Route::get('attendance/report', [AttendanceController::class, 'report']);
    Route::post('attendance', [AttendanceController::class, 'store']);
    Route::get('attendance/{id}', [AttendanceController::class, 'show']);
    Route::put('attendance/{id}', [AttendanceController::class, 'update']);
    Route::delete('attendance/{id}', [AttendanceController::class, 'destroy']);

    // Leave Types
    Route::get('leave-types', [LeaveTypeController::class, 'index']);
    Route::post('leave-types', [LeaveTypeController::class, 'store']);
    Route::put('leave-types/{id}', [LeaveTypeController::class, 'update']);
    Route::delete('leave-types/{id}', [LeaveTypeController::class, 'destroy']);

    // Leave Applications
    Route::get('leaves', [LeaveApplicationController::class, 'index']);
    Route::get('leave_list', [LeaveApplicationController::class, 'index']);
    Route::post('leaves', [LeaveApplicationController::class, 'store']);
    Route::put('leaves/{id}/status', [LeaveApplicationController::class, 'updateStatus']);
    Route::get('leaves/balance', [LeaveApplicationController::class, 'balance']);

    // Exports (CSV)
    Route::get('export/employees', [ExportController::class, 'exportEmployees']);
    Route::get('export/attendance', [ExportController::class, 'exportAttendance']);
    Route::get('export/leaves', [ExportController::class, 'exportLeaves']);
});

<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Attendance;
use App\Models\LeaveApplication;
use Illuminate\Http\Request;
use Carbon\Carbon;

class ExportController extends Controller
{
    /**
     * Export employees to CSV.
     */
    public function exportEmployees(Request $request)
    {
        $query = Employee::with(['department', 'designation'])->orderBy('employee_code');

        // Filters
        if ($request->has('department_id') && !empty($request->department_id)) {
            $query->where('department_id', $request->department_id);
        }
        if ($request->has('status') && !empty($request->status)) {
            $query->where('status', $request->status);
        }

        $employees = $query->get();

        $filename = 'employees_' . date('Y_m_d_H_i_s') . '.csv';

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Pragma'              => 'no-cache',
            'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
            'Expires'             => '0',
        ];

        $callback = function () use ($employees) {
            $handle = fopen('php://output', 'w');

            // UTF-8 BOM so Excel opens it correctly
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            // Header row
            fputcsv($handle, [
                'Employee Code', 'First Name', 'Last Name', 'Email', 'Phone',
                'Department', 'Designation', 'Salary', 'Joining Date', 'Status', 'Address',
            ]);

            foreach ($employees as $emp) {
                fputcsv($handle, [
                    $emp->employee_code,
                    $emp->first_name,
                    $emp->last_name,
                    $emp->email,
                    $emp->phone,
                    $emp->department ? $emp->department->name : '',
                    $emp->designation ? $emp->designation->name : '',
                    $emp->salary,
                    $emp->joining_date,
                    $emp->status,
                    $emp->address,
                ]);
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Export attendance to CSV.
     */
    public function exportAttendance(Request $request)
    {
        $request->validate([
            'start_date' => 'nullable|date',
            'end_date'   => 'nullable|date|after_or_equal:start_date',
        ]);

        $startDate = $request->start_date ?? Carbon::now()->startOfMonth()->toDateString();
        $endDate   = $request->end_date ?? Carbon::today()->toDateString();

        $query = Attendance::with(['employee.department', 'employee.designation'])
            ->whereBetween('date', [$startDate, $endDate])
            ->orderBy('date', 'desc');

        if ($request->has('department_id') && !empty($request->department_id)) {
            $query->whereHas('employee', function($q) use ($request) {
                $q->where('department_id', $request->department_id);
            });
        }

        if ($request->has('employee_id') && !empty($request->employee_id)) {
            $query->where('employee_id', $request->employee_id);
        }

        $attendances = $query->get();
        $filename = 'attendance_' . $startDate . '_to_' . $endDate . '.csv';

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Pragma'              => 'no-cache',
            'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
            'Expires'             => '0',
        ];

        $callback = function () use ($attendances) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($handle, [
                'Date', 'Employee Code', 'Employee Name', 'Department', 'Designation',
                'Check In', 'Check Out', 'Status', 'Remarks',
            ]);

            foreach ($attendances as $att) {
                fputcsv($handle, [
                    $att->date,
                    $att->employee ? $att->employee->employee_code : '',
                    $att->employee ? $att->employee->first_name . ' ' . $att->employee->last_name : '',
                    $att->employee && $att->employee->department ? $att->employee->department->name : '',
                    $att->employee && $att->employee->designation ? $att->employee->designation->name : '',
                    $att->check_in ?? '—',
                    $att->check_out ?? '—',
                    $att->status,
                    $att->remarks ?? '',
                ]);
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Export leave applications to CSV.
     */
    public function exportLeaves(Request $request)
    {
        $query = LeaveApplication::with(['employee', 'leaveType', 'approver']);

        if ($request->has('status') && !empty($request->status)) {
            $query->where('status', $request->status);
        }

        $leaves = $query->latest()->get();
        $filename = 'leaves_' . date('Y_m_d') . '.csv';

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Pragma'              => 'no-cache',
            'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
            'Expires'             => '0',
        ];

        $callback = function () use ($leaves) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($handle, [
                'Employee Code', 'Employee Name', 'Leave Type',
                'Start Date', 'End Date', 'Total Days', 'Reason',
                'Status', 'Approved By', 'Applied On',
            ]);

            foreach ($leaves as $leave) {
                fputcsv($handle, [
                    $leave->employee ? $leave->employee->employee_code : '',
                    $leave->employee ? $leave->employee->first_name . ' ' . $leave->employee->last_name : '',
                    $leave->leaveType ? $leave->leaveType->name : '',
                    $leave->start_date,
                    $leave->end_date,
                    $leave->total_days,
                    $leave->reason ?? '',
                    $leave->status,
                    $leave->approver ? $leave->approver->name : '',
                    $leave->created_at ? $leave->created_at->toDateString() : '',
                ]);
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }
}

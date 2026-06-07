<?php

namespace App\Http\Controllers;

use App\Models\LeaveApplication;
use App\Models\LeaveType;
use App\Models\Employee;
use App\Models\Attendance;
use Illuminate\Http\Request;
use Carbon\Carbon;

class LeaveApplicationController extends Controller
{
    /**
     * Get a listing of leave applications.
     */
    public function index(Request $request)
    {
        $query = LeaveApplication::with(['employee.department', 'leaveType', 'approver']);



        if ($request->has('status') && !empty($request->status)) {
            $query->where('status', $request->status);
        }

        if ($request->has('employee_id') && !empty($request->employee_id)) {
            $query->where('employee_id', $request->employee_id);
        }

        if ($request->has('department_id') && !empty($request->department_id)) {
            $query->whereHas('employee', function($q) use ($request) {
                $q->where('department_id', $request->department_id);
            });
        }

        $leaves = $query->latest()->paginate(15);
        return response()->json($leaves, 200);
    }

    /**
     * Submit a new leave application.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'employee_id'   => 'required|exists:employees,employee_id',
            'leave_type_id' => 'required|exists:leave_types,leave_type_id',
            'start_date'    => 'required|date|after_or_equal:today',
            'end_date'      => 'required|date|after_or_equal:start_date',
            'reason'        => 'nullable|string|max:1000',
        ]);

        $start = Carbon::parse($validated['start_date']);
        $end   = Carbon::parse($validated['end_date']);

        // Calculate total days (including start and end date, excluding Sundays)
        $totalDays = 0;
        $tempDate = $start->copy();
        while ($tempDate->lte($end)) {
            if ($tempDate->dayOfWeek !== Carbon::SUNDAY) {
                $totalDays++;
            }
            $tempDate->addDay();
        }

        // Validate leave balance
        $leaveType = LeaveType::find($validated['leave_type_id']);
        $usedDays = LeaveApplication::where('employee_id', $validated['employee_id'])
            ->where('leave_type_id', $validated['leave_type_id'])
            ->where('status', 'approved')
            ->whereYear('start_date', date('Y'))
            ->sum('total_days');

        $remaining = $leaveType->days_per_year - $usedDays;

        if ($totalDays > $remaining) {
            return response()->json([
                'message' => "Insufficient leave balance. You have {$remaining} days remaining for {$leaveType->name}."
            ], 422);
        }

        // Prevent overlapping leaves
        $overlap = LeaveApplication::where('employee_id', $validated['employee_id'])
            ->whereIn('status', ['pending', 'approved'])
            ->where(function($q) use ($start, $end) {
                $q->whereBetween('start_date', [$start->toDateString(), $end->toDateString()])
                  ->orWhereBetween('end_date', [$start->toDateString(), $end->toDateString()])
                  ->orWhere(function($q2) use ($start, $end) {
                      $q2->where('start_date', '<=', $start->toDateString())
                         ->where('end_date', '>=', $end->toDateString());
                  });
            })
            ->exists();

        if ($overlap) {
            return response()->json([
                'message' => 'You already have a leave application that overlaps with the selected dates.'
            ], 422);
        }

        $validated['total_days'] = $totalDays;
        $validated['status'] = 'pending';

        $leave = LeaveApplication::create($validated);
        $leave->load('employee', 'leaveType');

        return response()->json($leave, 201);
    }

    /**
     * Approve or reject a leave application.
     */
    public function updateStatus(Request $request, $id)
    {
        $leave = LeaveApplication::with(['employee', 'leaveType'])->find($id);

        if (!$leave) {
            return response()->json(['message' => 'Leave application not found.'], 404);
        }

        $request->validate([
            'status' => 'required|in:approved,rejected',
        ]);

        $user = $request->user();

        $leave->update([
            'status'      => $request->status,
            'approved_by' => $user ? $user->id : null,
        ]);

        return response()->json([
            'message' => 'Leave application ' . $request->status . ' successfully.',
            'leave'   => $leave->fresh(['employee', 'leaveType', 'approver'])
        ], 200);
    }

    /**
     * Get leave balances for an employee.
     */
    public function balance(Request $request)
    {
        $employeeId = $request->employee_id ?? $request->user()->employee_id;

        if (!$employeeId) {
            return response()->json(['message' => 'Employee ID is required.'], 422);
        }

        $leaveTypes = LeaveType::where('status', 'active')->get();
        $year = date('Y');
        $balances = [];

        foreach ($leaveTypes as $type) {
            $used = LeaveApplication::where('employee_id', $employeeId)
                ->where('leave_type_id', $type->leave_type_id)
                ->where('status', 'approved')
                ->whereYear('start_date', $year)
                ->sum('total_days');

            $balances[] = [
                'leave_type_id' => $type->leave_type_id,
                'name'          => $type->name,
                'code'          => $type->code,
                'days_per_year' => $type->days_per_year,
                'used'          => (int) $used,
                'remaining'     => max(0, $type->days_per_year - (int) $used),
            ];
        }

        return response()->json($balances, 200);
    }
}

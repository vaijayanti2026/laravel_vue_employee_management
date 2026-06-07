<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Employee;
use Illuminate\Http\Request;
use Carbon\Carbon;

class AttendanceController extends Controller
{
    /**
     * Get a list of attendance logs.
     */
    public function index(Request $request)
    {
        $query = Attendance::with(['employee.department', 'employee.designation']);

        if ($request->has('date') && !empty($request->date)) {
            $query->whereDate('date', $request->date);
        } else {
            // Default to today if no date specified
            $query->whereDate('date', Carbon::today());
        }

        if ($request->has('department_id') && !empty($request->department_id)) {
            $query->whereHas('employee', function($q) use ($request) {
                $q->where('department_id', $request->department_id);
            });
        }

        if ($request->has('employee_id') && !empty($request->employee_id)) {
            $query->where('employee_id', $request->employee_id);
        }

        $attendances = $query->get();
        return response()->json($attendances, 200);
    }

    /**
     * Check-in today for the logged-in employee.
     */
    public function checkIn(Request $request)
    {
        $user = $request->user();
        if (!$user->employee_id) {
            return response()->json(['message' => 'This user is not linked to any employee record.'], 400);
        }

        $today = Carbon::today()->toDateString();
        $now = Carbon::now()->toTimeString();

        // Check if attendance already exists for today
        $attendance = Attendance::where('employee_id', $user->employee_id)
            ->whereDate('date', $today)
            ->first();

        if ($attendance && $attendance->check_in) {
            return response()->json(['message' => 'Already checked in today.'], 400);
        }

        // Determine if late (e.g. check-in after 09:30 AM)
        $status = 'present';
        $graceTime = Carbon::createFromTimeString('09:30:00');
        if (Carbon::now()->greaterThan($graceTime)) {
            $status = 'late';
        }

        if ($attendance) {
            $attendance->update([
                'check_in' => $now,
                'status'   => $status,
            ]);
        } else {
            $attendance = Attendance::create([
                'employee_id' => $user->employee_id,
                'date'        => $today,
                'check_in'    => $now,
                'status'      => $status,
            ]);
        }

        return response()->json($attendance, 200);
    }

    /**
     * Check-out today for the logged-in employee.
     */
    public function checkOut(Request $request)
    {
        $user = $request->user();
        if (!$user->employee_id) {
            return response()->json(['message' => 'This user is not linked to any employee record.'], 400);
        }

        $today = Carbon::today()->toDateString();
        $now = Carbon::now()->toTimeString();

        $attendance = Attendance::where('employee_id', $user->employee_id)
            ->whereDate('date', $today)
            ->first();

        if (!$attendance) {
            return response()->json(['message' => 'You must check in before checking out.'], 400);
        }

        if ($attendance->check_out) {
            return response()->json(['message' => 'Already checked out today.'], 400);
        }

        $attendance->update([
            'check_out' => $now,
        ]);

        return response()->json($attendance, 200);
    }

    /**
     * Get today's check-in/out status of the logged-in employee.
     */
    public function status(Request $request)
    {
        $user = $request->user();
        if (!$user->employee_id) {
            return response()->json(null, 200);
        }

        $today = Carbon::today()->toDateString();
        $attendance = Attendance::where('employee_id', $user->employee_id)
            ->whereDate('date', $today)
            ->first();

        return response()->json($attendance, 200);
    }

    /**
     * Mark daily attendance for multiple employees.
     */
    public function mark(Request $request)
    {
        $request->validate([
            'date'              => 'required|date',
            'records'           => 'required|array',
            'records.*.employee_id' => 'required|exists:employees,employee_id',
            'records.*.status'      => 'required|in:present,absent,half_day,late',
            'records.*.check_in'    => 'nullable|string',
            'records.*.check_out'   => 'nullable|string',
            'records.*.remarks'     => 'nullable|string',
        ]);

        $date = Carbon::parse($request->date)->toDateString();
        $results = [];

        foreach ($request->records as $record) {
            $attendance = Attendance::updateOrCreate(
                [
                    'employee_id' => $record['employee_id'],
                    'date'        => $date,
                ],
                [
                    'status'    => $record['status'],
                    'check_in'  => $record['check_in'] ?: null,
                    'check_out' => $record['check_out'] ?: null,
                    'remarks'   => $record['remarks'] ?: null,
                ]
            );
            $results[] = $attendance;
        }

        return response()->json([
            'message' => 'Attendance logs updated successfully.',
            'results' => $results
        ], 200);
    }

    /**
     * Bulk mark attendance as present for all active employees.
     */
    public function bulkMark(Request $request)
    {
        $request->validate([
            'date'      => 'required|date',
            'check_in'  => 'nullable|string',
            'check_out' => 'nullable|string',
            'status'    => 'required|in:present,late',
        ]);

        $date = Carbon::parse($request->date)->toDateString();
        $activeEmployees = Employee::where('status', 'active')->get();
        $results = [];

        foreach ($activeEmployees as $emp) {
            // Check if already has log
            $exists = Attendance::where('employee_id', $emp->employee_id)
                ->whereDate('date', $date)
                ->exists();

            if (!$exists) {
                $attendance = Attendance::create([
                    'employee_id' => $emp->employee_id,
                    'date'        => $date,
                    'check_in'    => $request->check_in ?? '09:00:00',
                    'check_out'   => $request->check_out ?? '17:00:00',
                    'status'      => $request->status ?? 'present',
                ]);
                $results[] = $attendance;
            }
        }

        return response()->json([
            'message' => count($results) . ' employees marked successfully.',
            'marked'  => count($results)
        ], 200);
    }

    /**
     * Generate monthly attendance report with statistics.
     */
    public function report(Request $request)
    {
        $request->validate([
            'month'         => 'required|string', // Format: YYYY-MM
            'department_id' => 'nullable|exists:departments,department_id',
        ]);

        $monthStr = $request->month; // "2026-06"
        $year = intval(substr($monthStr, 0, 4));
        $month = intval(substr($monthStr, 5, 2));

        $startDate = Carbon::create($year, $month, 1)->startOfMonth();
        $endDate = Carbon::create($year, $month, 1)->endOfMonth();

        // If end date is in the future, cap it to today
        if ($endDate->isFuture()) {
            $endDate = Carbon::today();
        }

        // Count total working days in date range (excluding Sundays)
        $totalWorkingDays = 0;
        $tempDate = $startDate->copy();
        while ($tempDate->lte($endDate)) {
            if ($tempDate->dayOfWeek !== Carbon::SUNDAY) {
                $totalWorkingDays++;
            }
            $tempDate->addDay();
        }

        // Get employees
        $empQuery = Employee::with(['department', 'designation'])->where('status', 'active');
        if ($request->has('department_id') && !empty($request->department_id)) {
            $empQuery->where('department_id', $request->department_id);
        }
        $employees = $empQuery->get();

        $report = [];

        foreach ($employees as $employee) {
            $attendances = Attendance::where('employee_id', $employee->employee_id)
                ->whereBetween('date', [$startDate->toDateString(), $endDate->toDateString()])
                ->get();

            $present = $attendances->where('status', 'present')->count();
            $late = $attendances->where('status', 'late')->count();
            $halfDay = $attendances->where('status', 'half_day')->count();
            $absent = $attendances->where('status', 'absent')->count();

            // Leaves count
            $leave = $attendances->where('status', 'leave')->count();

            // Present days (half day counts as 0.5)
            $actualPresent = $present + $late + ($halfDay * 0.5);

            // Attendance percentage
            $percentage = $totalWorkingDays > 0 
                ? round(($actualPresent / $totalWorkingDays) * 100, 1) 
                : 100;

            // Cap percentage at 100
            if ($percentage > 100) $percentage = 100;

            $report[] = [
                'employee_id'   => $employee->employee_id,
                'employee_code' => $employee->employee_code,
                'name'          => $employee->first_name . ' ' . $employee->last_name,
                'department'    => $employee->department ? $employee->department->name : 'N/A',
                'designation'   => $employee->designation ? $employee->designation->name : 'N/A',
                'present'       => $present,
                'late'          => $late,
                'half_day'      => $halfDay,
                'absent'        => $absent,
                'leave'         => $leave,
                'working_days'  => $totalWorkingDays,
                'percentage'    => $percentage,
            ];
        }

        return response()->json([
            'working_days' => $totalWorkingDays,
            'report'       => $report
        ], 200);
    }

    /**
     * Store a single attendance record.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => 'required|exists:employees,employee_id',
            'date'        => 'required|date',
            'check_in'    => 'nullable|string',
            'check_out'   => 'nullable|string',
            'status'      => 'required|in:present,absent,half_day,late',
            'remarks'     => 'nullable|string|max:255',
        ]);

        // Check if attendance already exists for this employee and date
        $exists = Attendance::where('employee_id', $validated['employee_id'])
            ->whereDate('date', $validated['date'])
            ->exists();

        if ($exists) {
            return response()->json([
                'errors' => [
                    'date' => ['An attendance record already exists for this employee on this date.']
                ]
            ], 422);
        }

        $attendance = Attendance::create($validated);

        return response()->json($attendance, 201);
    }

    /**
     * Retrieve a single attendance record.
     */
    public function show($id)
    {
        $attendance = Attendance::with(['employee.department', 'employee.designation'])->findOrFail($id);
        return response()->json($attendance, 200);
    }

    /**
     * Update a single attendance record.
     */
    public function update(Request $request, $id)
    {
        $attendance = Attendance::findOrFail($id);

        $validated = $request->validate([
            'employee_id' => 'required|exists:employees,employee_id',
            'date'        => 'required|date',
            'check_in'    => 'nullable|string',
            'check_out'   => 'nullable|string',
            'status'      => 'required|in:present,absent,half_day,late',
            'remarks'     => 'nullable|string|max:255',
        ]);

        // Check if another attendance record exists for this employee and date
        $exists = Attendance::where('employee_id', $validated['employee_id'])
            ->whereDate('date', $validated['date'])
            ->where('attendance_id', '!=', $id)
            ->exists();

        if ($exists) {
            return response()->json([
                'errors' => [
                    'date' => ['Another attendance record already exists for this employee on this date.']
                ]
            ], 422);
        }

        $attendance->update($validated);

        return response()->json($attendance, 200);
    }

    /**
     * Delete a single attendance record.
     */
    public function destroy($id)
    {
        $attendance = Attendance::findOrFail($id);
        $attendance->delete();

        return response()->json([
            'message' => 'Attendance record deleted successfully.'
        ], 200);
    }
}

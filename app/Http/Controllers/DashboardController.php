<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Department;
use App\Models\Attendance;
use App\Models\LeaveApplication;
use Illuminate\Http\Request;
use Carbon\Carbon;

class DashboardController extends Controller
{
    /**
     * Get all dashboard statistics.
     */
    public function stats(Request $request)
    {
        $today = Carbon::today()->toDateString();
        $currentYear = date('Y');

        // --- Employee Stats ---
        $totalEmployees  = Employee::where('status', 'active')->count();
        $newThisMonth    = Employee::whereMonth('created_at', date('m'))
                            ->whereYear('created_at', $currentYear)
                            ->count();

        // --- Today's Attendance ---
        $todayAttendance = Attendance::whereDate('date', $today)->get();
        $presentToday    = $todayAttendance->whereIn('status', ['present', 'late'])->count();
        $lateToday       = $todayAttendance->where('status', 'late')->count();
        $absentToday     = $todayAttendance->where('status', 'absent')->count();
        $onLeaveToday    = $todayAttendance->where('status', 'leave')->count();
        $notMarkedToday  = max(0, $totalEmployees - $todayAttendance->count());

        // --- Leave Stats ---
        $pendingLeaves   = LeaveApplication::where('status', 'pending')->count();

        // --- Department-wise headcount ---
        $departments = Department::withCount([
            'employees' => function($q) {
                $q->where('status', 'active');
            }
        ])->get()->map(function($dept) {
            return [
                'name'  => $dept->name,
                'count' => $dept->employees_count,
            ];
        });

        // --- Monthly Attendance Chart (last 6 months) ---
        $monthlyChart = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = Carbon::now()->subMonths($i);
            $label = $month->format('M Y');
            $firstDay = $month->copy()->startOfMonth()->toDateString();
            $lastDay  = $month->copy()->endOfMonth()->toDateString();

            // Don't exceed today
            if ($month->copy()->endOfMonth()->isFuture()) {
                $lastDay = Carbon::today()->toDateString();
            }

            $present = Attendance::whereBetween('date', [$firstDay, $lastDay])
                ->whereIn('status', ['present', 'late'])
                ->count();

            $absent = Attendance::whereBetween('date', [$firstDay, $lastDay])
                ->where('status', 'absent')
                ->count();

            $monthlyChart[] = [
                'label'   => $label,
                'present' => $present,
                'absent'  => $absent,
            ];
        }

        // --- Today's Attendance List (with employee names) ---
        $todayList = Attendance::with(['employee:employee_id,first_name,last_name,department_id,photo_path', 'employee.department:department_id,name'])
            ->whereDate('date', $today)
            ->latest()
            ->take(10)
            ->get();

        // --- Recent Employees ---
        $recentEmployees = Employee::with(['department', 'designation'])
            ->where('status', 'active')
            ->latest()
            ->take(5)
            ->get();

        // --- Pending Leaves List ---
        $pendingLeavesList = LeaveApplication::with(['employee:employee_id,first_name,last_name', 'leaveType:leave_type_id,name'])
            ->where('status', 'pending')
            ->latest()
            ->take(5)
            ->get();

        return response()->json([
            'summary' => [
                'total_employees'  => $totalEmployees,
                'new_this_month'   => $newThisMonth,
                'present_today'    => $presentToday,
                'late_today'       => $lateToday,
                'absent_today'     => $absentToday,
                'on_leave_today'   => $onLeaveToday,
                'not_marked_today' => $notMarkedToday,
                'pending_leaves'   => $pendingLeaves,
            ],
            'departments'        => $departments,
            'monthly_chart'      => $monthlyChart,
            'today_attendance'   => $todayList,
            'recent_employees'   => $recentEmployees,
            'pending_leaves_list'=> $pendingLeavesList,
        ], 200);
    }
}

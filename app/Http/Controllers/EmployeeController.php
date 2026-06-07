<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\File;

class EmployeeController extends Controller
{
    /**
     * Display a listing of employees.
     */
    public function index(Request $request)
    {
        $query = Employee::with(['department', 'designation', 'user']);

        // Search by name, code, email
        if ($request->has('search') && !empty($request->search)) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('employee_name', 'like', "%{$search}%")
                  ->orWhere('employee_code', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // Filter by department
        if ($request->has('department_id') && !empty($request->department_id)) {
            $query->where('department_id', $request->department_id);
        }

        // Filter by designation
        if ($request->has('designation_id') && !empty($request->designation_id)) {
            $query->where('designation_id', $request->designation_id);
        }

        // Filter by status
        if ($request->has('status') && !empty($request->status)) {
            $query->where('status', $request->status);
        }

        // Paginate 10 records per page
        $employees = $query->latest()->paginate(10);

        return response()->json($employees, 200);
    }

    /**
     * Store a newly created employee.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'employee_name' => 'required|string|max:255',
            'email' => 'required|email|unique:employees,email',
            'phone' => 'nullable|string|max:20',
            'position' => 'nullable|string|max:255',
            // department_id optional, validate existence if provided
            'department_id' => 'nullable|exists:departments,department_id',
            // designation_id optional, default to 1 if not provided
            'designation_id' => 'nullable',
            'salary' => 'required|numeric|min:0',
            'joining_date' => 'required|date',
            'status' => 'required|in:active,inactive',
            'address' => 'nullable|string',
            'photo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            // Login credentials option
            'create_login' => 'nullable|boolean',
            'password' => 'required_if:create_login,true|string|min:6|nullable',
            'role' => 'required_if:create_login,true|in:admin,hr,manager,employee|nullable',
        ]);

        // Set defaults for optional foreign keys
        $validated['department_id'] = $validated['department_id'] ?? null;
        $validated['designation_id'] = $validated['designation_id'] ?? 1;

        // Auto-generate employee code (e.g. EMP20260001)
        $year = date('Y');
        $lastEmployee = Employee::withTrashed()
            ->where('employee_code', 'like', "EMP{$year}%")
            ->orderBy('employee_code', 'desc')
            ->first();

        if ($lastEmployee) {
            $lastSeq = intval(substr($lastEmployee->employee_code, 7));
            $newSeq = $lastSeq + 1;
        } else {
            $newSeq = 1;
        }
        $employeeCode = 'EMP' . $year . str_pad($newSeq, 4, '0', STR_PAD_LEFT);
        $validated['employee_code'] = $employeeCode;

        // Handle profile photo upload
        if ($request->hasFile('photo')) {
            $file = $request->file('photo');
            $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            // Ensure folder exists
            if (!File::isDirectory(public_path('uploads/photos'))) {
                File::makeDirectory(public_path('uploads/photos'), 0777, true, true);
            }
            $file->move(public_path('uploads/photos'), $filename);
            $validated['photo_path'] = '/uploads/photos/' . $filename;
        }

        // Create Employee
        $employee = Employee::create($validated);

        // Auto-create login user if selected
        if ($request->create_login === 'true' || $request->create_login === true) {
            $user = User::create([
                'name'        => $employee->employee_name,
                'email'       => $employee->email,
                'password'    => Hash::make($request->password),
                'role'        => $request->role ?? 'employee',
                'employee_id' => $employee->employee_id,
            ]);

            // Link user back to employee
            $employee->update(['user_id' => $user->id]);
        }

        $employee->load('department', 'designation', 'user');

        return response()->json($employee, 201);
    }

    /**
     * Display the specified employee.
     */
    public function show($id)
    {
        $employee = Employee::with([
            'department',
            'designation',
            'user',
            'attendances' => function($q) {
                $q->orderBy('date', 'desc')->take(30);
            },
            'leaves' => function($q) {
                $q->with('leaveType')->orderBy('start_date', 'desc');
            }
        ])->find($id);

        if (!$employee) {
            return response()->json(['message' => 'Employee not found.'], 404);
        }

        return response()->json($employee, 200);
    }

    /**
     * Update the specified employee.
     */
    public function update(Request $request, $id)
    {
        $employee = Employee::find($id);

        if (!$employee) {
            return response()->json(['message' => 'Employee not found.'], 404);
        }

        $validated = $request->validate([
            'employee_name' => 'required|string|max:255',
            'email' => 'required|email|unique:employees,email,' . $employee->employee_id . ',employee_id',
            'department_id'  => 'nullable|exists:departments,department_id',
            'designation_id' => 'nullable|exists:designations,designation_id',
            'salary'         => 'required|numeric|min:0',
            'joining_date'   => 'required|date',
            'status'         => 'required|in:active,inactive',
            'position' => 'nullable|string|max:255',
            'photo'          => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'address'        => 'nullable|string',
            'password'       => 'nullable|string|min:6',
            'role'           => 'nullable|in:admin,hr,manager,employee',
        ]);

        // Handle photo upload and replace old
        if ($request->hasFile('photo')) {
            // Delete old photo if exists
            if ($employee->photo_path) {
                $oldPath = public_path($employee->photo_path);
                if (File::exists($oldPath)) {
                    File::delete($oldPath);
                }
            }

            $file = $request->file('photo');
            $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            if (!File::isDirectory(public_path('uploads/photos'))) {
                File::makeDirectory(public_path('uploads/photos'), 0777, true, true);
            }
            $file->move(public_path('uploads/photos'), $filename);
            $validated['photo_path'] = '/uploads/photos/' . $filename;
        }

        $employee->update($validated);

        // If user login is linked, keep email updated
        if ($employee->user) {
            $userUpdate = [
                'name'  => $employee->employee_name,
                'email' => $employee->email,
            ];
            if ($request->has('role') && !empty($request->role)) {
                $userUpdate['role'] = $request->role;
            }
            if ($request->has('password') && !empty($request->password)) {
                $userUpdate['password'] = Hash::make($request->password);
            }
            $employee->user->update($userUpdate);
        }

        $employee->load('department', 'designation', 'user');

        return response()->json($employee, 200);
    }

    /**
     * Remove the specified employee (Soft Delete).
     */
    public function destroy($id)
    {
        $employee = Employee::find($id);

        if (!$employee) {
            return response()->json(['message' => 'Employee not found.'], 404);
        }

        // If a user login is linked, deactivate it or soft delete it
        if ($employee->user) {
            // Drop Sanctum tokens to force log out
            $employee->user->tokens()->delete();
        }

        $employee->delete();
        return response()->json(['message' => 'Employee record soft deleted successfully.'], 200);
        }

    /**
     * Return a lightweight list of employees for dropdowns.
     */
    public function dropdown()
    {
        $employees = Employee::select('employee_id', 'employee_name')->get();
        $list = $employees->map(function ($e) {
            return [
                'employee_id' => $e->employee_id,
                'name' => $e->employee_name,
            ];
        });
        return response()->json($list);
    }
}

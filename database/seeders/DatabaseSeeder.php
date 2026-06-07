<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\LeaveType;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * @return void
     */
    public function run()
    {
        // ============================================================
        // 1. Departments
        // ============================================================
        $departments = [
            ['name' => 'Human Resources',      'code' => 'HR',   'description' => 'Human Resources department', 'status' => 'active'],
            ['name' => 'Engineering',           'code' => 'ENG',  'description' => 'Engineering and development', 'status' => 'active'],
            ['name' => 'Finance',               'code' => 'FIN',  'description' => 'Finance and accounting',      'status' => 'active'],
            ['name' => 'Sales & Marketing',     'code' => 'SAL',  'description' => 'Sales and marketing',        'status' => 'active'],
            ['name' => 'Operations',            'code' => 'OPS',  'description' => 'Business operations',        'status' => 'active'],
        ];

        foreach ($departments as $dept) {
            Department::firstOrCreate(['code' => $dept['code']], $dept);
        }

        $hrDept  = Department::where('code', 'HR')->first();
        $engDept = Department::where('code', 'ENG')->first();
        $finDept = Department::where('code', 'FIN')->first();
        $salDept = Department::where('code', 'SAL')->first();
        $opsDept = Department::where('code', 'OPS')->first();

        // ============================================================
        // 2. Designations
        // ============================================================
        $designations = [
            ['name' => 'HR Manager',             'department_id' => $hrDept->department_id,  'status' => 'active'],
            ['name' => 'HR Executive',            'department_id' => $hrDept->department_id,  'status' => 'active'],
            ['name' => 'Senior Engineer',         'department_id' => $engDept->department_id, 'status' => 'active'],
            ['name' => 'Junior Engineer',         'department_id' => $engDept->department_id, 'status' => 'active'],
            ['name' => 'Finance Manager',         'department_id' => $finDept->department_id, 'status' => 'active'],
            ['name' => 'Accountant',              'department_id' => $finDept->department_id, 'status' => 'active'],
            ['name' => 'Sales Manager',           'department_id' => $salDept->department_id, 'status' => 'active'],
            ['name' => 'Operations Manager',      'department_id' => $opsDept->department_id, 'status' => 'active'],
        ];

        foreach ($designations as $desg) {
            Designation::firstOrCreate(['name' => $desg['name'], 'department_id' => $desg['department_id']], $desg);
        }

        $hrManagerDesg   = Designation::where('name', 'HR Manager')->first();
        $seniorEngDesg   = Designation::where('name', 'Senior Engineer')->first();
        $finManagerDesg  = Designation::where('name', 'Finance Manager')->first();
        $salesManagerDesg = Designation::where('name', 'Sales Manager')->first();
        $opsManagerDesg  = Designation::where('name', 'Operations Manager')->first();

        // ============================================================
        // 3. Leave Types
        // ============================================================
        $leaveTypes = [
            ['name' => 'Casual Leave',  'code' => 'CL',  'days_per_year' => 12, 'status' => 'active'],
            ['name' => 'Sick Leave',    'code' => 'SL',  'days_per_year' => 10, 'status' => 'active'],
            ['name' => 'Annual Leave',  'code' => 'AL',  'days_per_year' => 15, 'status' => 'active'],
            ['name' => 'Unpaid Leave',  'code' => 'UL',  'days_per_year' => 30, 'status' => 'active'],
            ['name' => 'Maternity Leave', 'code' => 'ML', 'days_per_year' => 90, 'status' => 'active'],
        ];

        foreach ($leaveTypes as $type) {
            LeaveType::firstOrCreate(['code' => $type['code']], $type);
        }

        // ============================================================
        // 4. Create Employees
        // ============================================================
        $year = date('Y');

        $employeeData = [
            [
                'employee_code'  => "EMP{$year}0001",
                'first_name'     => 'Arif',
                'last_name'      => 'Hossain',
                'email'          => 'admin@example.com',
                'phone'          => '01700000001',
                'department_id'  => $hrDept->department_id,
                'designation_id' => $hrManagerDesg->designation_id,
                'salary'         => 80000,
                'joining_date'   => '2024-01-01',
                'status'         => 'active',
                'address'        => 'Dhaka, Bangladesh',
            ],
            [
                'employee_code'  => "EMP{$year}0002",
                'first_name'     => 'Nadia',
                'last_name'      => 'Rahman',
                'email'          => 'hr@example.com',
                'phone'          => '01700000002',
                'department_id'  => $hrDept->department_id,
                'designation_id' => $hrManagerDesg->designation_id,
                'salary'         => 65000,
                'joining_date'   => '2024-02-01',
                'status'         => 'active',
                'address'        => 'Chittagong, Bangladesh',
            ],
            [
                'employee_code'  => "EMP{$year}0003",
                'first_name'     => 'Kamal',
                'last_name'      => 'Uddin',
                'email'          => 'manager@example.com',
                'phone'          => '01700000003',
                'department_id'  => $engDept->department_id,
                'designation_id' => $seniorEngDesg->designation_id,
                'salary'         => 75000,
                'joining_date'   => '2024-03-01',
                'status'         => 'active',
                'address'        => 'Sylhet, Bangladesh',
            ],
            [
                'employee_code'  => "EMP{$year}0004",
                'first_name'     => 'Sumaiya',
                'last_name'      => 'Islam',
                'email'          => 'employee@example.com',
                'phone'          => '01700000004',
                'department_id'  => $finDept->department_id,
                'designation_id' => $finManagerDesg->designation_id,
                'salary'         => 55000,
                'joining_date'   => '2024-04-01',
                'status'         => 'active',
                'address'        => 'Rajshahi, Bangladesh',
            ],
            [
                'employee_code'  => "EMP{$year}0005",
                'first_name'     => 'Tanvir',
                'last_name'      => 'Ahmed',
                'email'          => 'tanvir@example.com',
                'phone'          => '01700000005',
                'department_id'  => $salDept->department_id,
                'designation_id' => $salesManagerDesg->designation_id,
                'salary'         => 60000,
                'joining_date'   => '2024-05-01',
                'status'         => 'active',
                'address'        => 'Khulna, Bangladesh',
            ],
        ];

        $userMap = [
            'admin@example.com'    => ['role' => 'admin'],
            'hr@example.com'       => ['role' => 'hr'],
            'manager@example.com'  => ['role' => 'manager'],
            'employee@example.com' => ['role' => 'employee'],
        ];

        foreach ($employeeData as $empData) {
            $employee = Employee::firstOrCreate(
                ['employee_code' => $empData['employee_code']],
                $empData
            );

            // Create linked user login if in userMap
            if (isset($userMap[$empData['email']])) {
                $user = User::firstOrCreate(
                    ['email' => $empData['email']],
                    [
                        'name'        => $empData['first_name'] . ' ' . $empData['last_name'],
                        'email'       => $empData['email'],
                        'password'    => Hash::make('password'),
                        'role'        => $userMap[$empData['email']]['role'],
                        'employee_id' => $employee->employee_id,
                    ]
                );

                // Link user_id back to employee
                if (!$employee->user_id) {
                    $employee->update(['user_id' => $user->id]);
                }
            }
        }

        $this->command->info('✅ Database seeded successfully!');
        $this->command->info('Login Credentials:');
        $this->command->info('  Admin:    admin@example.com    / password');
        $this->command->info('  HR:       hr@example.com       / password');
        $this->command->info('  Manager:  manager@example.com  / password');
        $this->command->info('  Employee: employee@example.com / password');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Employee extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'employees';
    protected $primaryKey = 'employee_id';
    public $incrementing = true;

    protected $fillable = [
        'employee_code',
        'employee_name',
                'email',
        'phone',
        'position',

        'department_id',
        'designation_id',
        'salary',
        'joining_date',
        'status',
        'address',
        'photo_path',
        'user_id',
    ];

    protected $dates = ['joining_date', 'deleted_at'];

    /**
     * Get the employee's full name.
     */
    public function getFullNameAttribute()
    {
        return $this->employee_name;
    }

    /**
     * Get the department that owns the employee.
     */
    public function department()
    {
        return $this->belongsTo(Department::class, 'department_id', 'department_id');
    }

    /**
     * Get the designation that owns the employee.
     */
    public function designation()
    {
        return $this->belongsTo(Designation::class, 'designation_id', 'designation_id');
    }

    /**
     * Get the user account linked to the employee.
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    /**
     * Get the attendances for the employee.
     */
    public function attendances()
    {
        return $this->hasMany(Attendance::class, 'employee_id', 'employee_id');
    }

    /**
     * Get the leave applications for the employee.
     */
    public function leaves()
    {
        return $this->hasMany(LeaveApplication::class, 'employee_id', 'employee_id');
    }
}

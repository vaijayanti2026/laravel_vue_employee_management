<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LeaveApplication extends Model
{
    use HasFactory;

    protected $table = 'leave_applications';
    protected $primaryKey = 'leave_application_id';
    public $incrementing = true;

    protected $fillable = [
        'employee_id',
        'leave_type_id',
        'start_date',
        'end_date',
        'total_days',
        'reason',
        'status',
        'approved_by',
    ];

    protected $dates = ['start_date', 'end_date'];

    /**
     * Get the employee that applied for the leave.
     */
    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_id', 'employee_id');
    }

    /**
     * Get the leave type.
     */
    public function leaveType()
    {
        return $this->belongsTo(LeaveType::class, 'leave_type_id', 'leave_type_id');
    }

    /**
     * Get the user who approved or rejected the leave application.
     */
    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by', 'id');
    }
}

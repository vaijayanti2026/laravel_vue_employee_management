<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LeaveType extends Model
{
    use HasFactory;

    protected $table = 'leave_types';
    protected $primaryKey = 'leave_type_id';
    public $incrementing = true;

    protected $fillable = [
        'name',
        'code',
        'days_per_year',
        'status',
    ];

    /**
     * Get the leave applications associated with the leave type.
     */
    public function leaveApplications()
    {
        return $this->hasMany(LeaveApplication::class, 'leave_type_id', 'leave_type_id');
    }
}

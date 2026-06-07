<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Designation extends Model
{
    use HasFactory;

    protected $table = 'designations';
    protected $primaryKey = 'designation_id';
    public $incrementing = true;

    protected $fillable = [
        'name',
        'department_id',
        'description',
        'status',
    ];

    /**
     * Get the department that owns the designation.
     */
    public function department()
    {
        return $this->belongsTo(Department::class, 'department_id', 'department_id');
    }

    /**
     * Get the employees associated with the designation.
     */
    public function employees()
    {
        return $this->hasMany(Employee::class, 'designation_id', 'designation_id');
    }
}

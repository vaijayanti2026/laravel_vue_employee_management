<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Department extends Model
{
    use HasFactory;

    protected $table = 'departments';
    protected $primaryKey = 'department_id';
    public $incrementing = true;

    protected $fillable = [
        'name',
        'code',
        'description',
        'status',
    ];

    /**
     * Get the designations associated with the department.
     */
    public function designations()
    {
        return $this->hasMany(Designation::class, 'department_id', 'department_id');
    }

    /**
     * Get the employees associated with the department.
     */
    public function employees()
    {
        return $this->hasMany(Employee::class, 'department_id', 'department_id');
    }
}

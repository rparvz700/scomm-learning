<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EmployeeSTL extends Model
{
    use HasFactory;

    protected $connection = 'hr_tool_stl';
    protected $table = 'employee_table';

}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmployeeExperience extends Model
{
    protected $fillable = ['employee_id', 'company_name', 'designation', 'from_date', 'to_date', 'responsibilities'];

    protected function casts(): array
    {
        return ['from_date' => 'date', 'to_date' => 'date'];
    }
}

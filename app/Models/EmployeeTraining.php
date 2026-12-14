<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmployeeTraining extends Model
{
    protected $fillable = ['employee_id', 'title', 'provider', 'completion_date', 'duration'];

    protected function casts(): array
    {
        return ['completion_date' => 'date'];
    }
}

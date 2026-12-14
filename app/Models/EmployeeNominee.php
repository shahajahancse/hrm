<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmployeeNominee extends Model
{
    protected $fillable = ['employee_id', 'name', 'relation', 'phone', 'nid_no', 'share_percentage'];
}

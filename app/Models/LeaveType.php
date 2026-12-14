<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LeaveType extends Model
{
    protected $fillable = ['company_id', 'name', 'code', 'annual_days', 'is_paid', 'is_earn_leave', 'is_active'];

    protected function casts(): array
    {
        return ['is_paid' => 'boolean', 'is_earn_leave' => 'boolean', 'is_active' => 'boolean'];
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AttendanceBonusRule extends Model
{
    protected $fillable = [
        'company_id', 'name', 'amount', 'max_absent', 'max_late_days',
        'max_late_minutes', 'max_leave_days', 'is_active',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}

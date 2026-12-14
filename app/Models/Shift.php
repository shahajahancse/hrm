<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Shift extends Model
{
    protected $fillable = [
        'company_id', 'name', 'code', 'start_time', 'end_time',
        'grace_minutes', 'half_day_minutes', 'is_night_shift', 'is_default', 'is_active',
    ];

    protected function casts(): array
    {
        return ['is_night_shift' => 'boolean', 'is_default' => 'boolean', 'is_active' => 'boolean'];
    }
}

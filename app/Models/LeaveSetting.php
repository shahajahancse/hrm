<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LeaveSetting extends Model
{
    protected $fillable = ['company_id', 'late_days_threshold', 'deduct_days', 'deduct_from', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}

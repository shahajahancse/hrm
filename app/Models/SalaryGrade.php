<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalaryGrade extends Model
{
    protected $fillable = [
        'company_id', 'name', 'min_salary', 'max_salary',
        'basic_percent', 'house_rent_percent', 'medical_allowance',
        'food_allowance', 'transport_allowance', 'ot_multiplier', 'ot_divisor',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'min_salary' => 'decimal:2',
            'max_salary' => 'decimal:2',
            'basic_percent' => 'decimal:2',
            'house_rent_percent' => 'decimal:2',
            'medical_allowance' => 'decimal:2',
            'food_allowance' => 'decimal:2',
            'transport_allowance' => 'decimal:2',
            'ot_multiplier' => 'decimal:2',
            'ot_divisor' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AllowanceSetting extends Model
{
    protected $fillable = [
        'company_id', 'name', 'type', 'value', 'tax_free_limit',
        'city_specific', 'city_name', 'city_value', 'is_active',
    ];

    protected function casts(): array
    {
        return ['city_specific' => 'boolean', 'is_active' => 'boolean'];
    }
}

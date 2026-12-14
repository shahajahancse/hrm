<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LunchVendor extends Model
{
    protected $fillable = ['company_id', 'name', 'phone', 'address', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}

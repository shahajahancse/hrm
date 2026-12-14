<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Holiday extends Model
{
    protected $fillable = ['company_id', 'title', 'holiday_date', 'type', 'unit_id', 'branch_id'];

    protected function casts(): array
    {
        return ['holiday_date' => 'date'];
    }
}

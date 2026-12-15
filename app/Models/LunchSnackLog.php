<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LunchSnackLog extends Model
{
    protected $fillable = ['company_id', 'employee_id', 'meal_date', 'meal_type', 'quantity', 'unit_cost', 'total_cost'];

    protected function casts(): array
    {
        return ['meal_date' => 'date'];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}

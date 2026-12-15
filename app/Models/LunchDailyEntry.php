<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LunchDailyEntry extends Model
{
    protected $fillable = ['company_id', 'employee_id', 'lunch_package_id', 'lunch_date', 'qty', 'employee_amount', 'company_amount', 'is_manual', 'remarks'];

    protected function casts(): array
    {
        return ['lunch_date' => 'date', 'is_manual' => 'boolean'];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(LunchPackage::class, 'lunch_package_id');
    }
}

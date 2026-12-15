<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Asset extends Model
{
    protected $fillable = ['company_id', 'name', 'asset_code', 'category', 'assigned_employee_id', 'assigned_date', 'status'];

    protected function casts(): array
    {
        return ['assigned_date' => 'date'];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'assigned_employee_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Movement extends Model
{
    protected $fillable = [
        'company_id', 'employee_id', 'movement_date', 'out_time', 'in_time',
        'destination', 'purpose', 'status', 'approved_by',
    ];

    protected function casts(): array
    {
        return ['movement_date' => 'date'];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}

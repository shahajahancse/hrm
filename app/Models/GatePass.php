<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GatePass extends Model
{
    protected $fillable = [
        'company_id', 'employee_id', 'pass_number', 'pass_date',
        'out_time', 'return_time', 'pass_type', 'reason', 'issued_by',
    ];

    protected function casts(): array
    {
        return ['pass_date' => 'date'];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}

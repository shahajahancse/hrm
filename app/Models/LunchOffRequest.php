<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LunchOffRequest extends Model
{
    protected $fillable = ['company_id', 'employee_id', 'request_date', 'request_type', 'extra_qty', 'status'];

    protected function casts(): array
    {
        return ['request_date' => 'date'];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}

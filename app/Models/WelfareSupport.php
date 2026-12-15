<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WelfareSupport extends Model
{
    protected $fillable = ['company_id', 'employee_id', 'support_type', 'amount', 'request_date', 'details', 'status', 'approved_by'];

    protected function casts(): array
    {
        return ['request_date' => 'date'];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}

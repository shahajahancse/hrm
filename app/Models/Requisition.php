<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Requisition extends Model
{
    protected $fillable = ['company_id', 'employee_id', 'req_type', 'title', 'amount', 'req_date', 'details', 'status', 'approved_by'];

    protected function casts(): array
    {
        return ['req_date' => 'date'];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}

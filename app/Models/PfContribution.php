<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PfContribution extends Model
{
    protected $fillable = ['company_id', 'employee_id', 'salary_month', 'employee_amount', 'employer_amount', 'interest_amount', 'total_added', 'is_disbursed', 'disbursed_at'];

    protected function casts(): array
    {
        return ['is_disbursed' => 'boolean', 'disbursed_at' => 'date'];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}

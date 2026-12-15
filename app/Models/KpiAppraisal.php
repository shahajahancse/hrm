<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KpiAppraisal extends Model
{
    protected $fillable = ['company_id', 'employee_id', 'review_period', 'goal_type', 'kpi_title', 'target_score', 'achieved_score', 'remarks'];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EarnLeave extends Model
{
    protected $fillable = [
        'company_id', 'employee_id', 'year', 'present_days',
        'earned_days', 'encashed_days', 'encashment_amount', 'is_paid',
    ];

    protected function casts(): array
    {
        return ['is_paid' => 'boolean'];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}

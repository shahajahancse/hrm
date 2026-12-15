<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FestivalBonus extends Model
{
    protected $fillable = [
        'company_id', 'employee_id', 'festival_name', 'effective_date',
        'religion', 'service_days', 'bonus_percentage', 'basis', 'bonus_amount',
    ];

    protected function casts(): array
    {
        return ['effective_date' => 'date'];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}

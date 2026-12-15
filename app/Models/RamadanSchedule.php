<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RamadanSchedule extends Model
{
    protected $fillable = [
        'company_id', 'unit_id', 'branch_id', 'shift_id', 'title',
        'from_date', 'to_date', 'iftar_break_minutes', 'override_roster', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'from_date' => 'date',
            'to_date' => 'date',
            'override_roster' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}

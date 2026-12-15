<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SnackDistribution extends Model
{
    protected $fillable = ['company_id', 'snack_item_id', 'employee_id', 'snack_date', 'qty', 'total_cost', 'remarks'];

    protected function casts(): array
    {
        return ['snack_date' => 'date'];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(SnackItem::class, 'snack_item_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}

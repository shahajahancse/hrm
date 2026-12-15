<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SnackItem extends Model
{
    protected $fillable = ['company_id', 'snack_vendor_id', 'name', 'category', 'unit', 'in_qty', 'out_qty', 'unit_price', 'entry_date', 'is_active'];

    protected function casts(): array
    {
        return ['entry_date' => 'date', 'is_active' => 'boolean'];
    }

    public function getAvailableStockAttribute(): float
    {
        return max(0, (float) $this->in_qty - (float) $this->out_qty);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(SnackVendor::class, 'snack_vendor_id');
    }
}

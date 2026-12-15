<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StoreTransaction extends Model
{
    protected $fillable = ['company_id', 'store_item_id', 'employee_id', 'txn_type', 'quantity', 'txn_date', 'remarks'];

    protected function casts(): array
    {
        return ['txn_date' => 'date'];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(StoreItem::class, 'store_item_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}

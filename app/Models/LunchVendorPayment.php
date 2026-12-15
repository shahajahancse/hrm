<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LunchVendorPayment extends Model
{
    protected $fillable = ['company_id', 'lunch_vendor_id', 'payment_date', 'amount', 'remarks'];

    protected function casts(): array
    {
        return ['payment_date' => 'date'];
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(LunchVendor::class, 'lunch_vendor_id');
    }
}

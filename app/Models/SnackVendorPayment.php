<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SnackVendorPayment extends Model
{
    protected $fillable = ['company_id', 'snack_vendor_id', 'payment_date', 'amount', 'remarks'];

    protected function casts(): array
    {
        return ['payment_date' => 'date'];
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(SnackVendor::class, 'snack_vendor_id');
    }
}

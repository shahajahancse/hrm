<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LunchPackage extends Model
{
    protected $fillable = ['company_id', 'lunch_vendor_id', 'name', 'menu_items', 'total_price', 'company_subsidy', 'employee_payable', 'is_default'];

    protected function casts(): array
    {
        return ['is_default' => 'boolean'];
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(LunchVendor::class, 'lunch_vendor_id');
    }
}

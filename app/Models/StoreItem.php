<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StoreItem extends Model
{
    protected $fillable = ['company_id', 'name', 'sku', 'unit', 'stock_qty', 'unit_price'];
}

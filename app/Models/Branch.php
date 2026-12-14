<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Branch extends Model
{
    protected $fillable = ['company_id', 'name', 'code', 'address', 'ta_rate_per_km', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'ta_rate_per_km' => 'decimal:2'];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeAllowance extends Model
{
    protected $fillable = ['employee_id', 'allowance_setting_id', 'is_enabled', 'custom_value'];

    protected function casts(): array
    {
        return ['is_enabled' => 'boolean'];
    }

    public function allowanceSetting(): BelongsTo
    {
        return $this->belongsTo(AllowanceSetting::class);
    }
}

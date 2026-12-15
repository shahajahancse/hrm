<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PayrollRun extends Model
{
    protected $fillable = ['company_id', 'salary_month', 'is_locked', 'processed_by', 'processed_at'];

    protected function casts(): array
    {
        return ['is_locked' => 'boolean', 'processed_at' => 'datetime'];
    }

    public function sheets(): HasMany
    {
        return $this->hasMany(SalarySheet::class);
    }
}

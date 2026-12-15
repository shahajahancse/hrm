<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DisciplineRecognition extends Model
{
    protected $fillable = ['company_id', 'employee_id', 'record_type', 'title', 'incident_date', 'description', 'action_taken', 'status'];

    protected function casts(): array
    {
        return ['incident_date' => 'date'];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}

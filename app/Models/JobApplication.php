<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JobApplication extends Model
{
    protected $fillable = ['company_id', 'job_post_id', 'applicant_name', 'email', 'phone', 'stage', 'interview_at'];

    protected function casts(): array
    {
        return ['interview_at' => 'datetime'];
    }

    public function jobPost(): BelongsTo
    {
        return $this->belongsTo(JobPost::class);
    }
}

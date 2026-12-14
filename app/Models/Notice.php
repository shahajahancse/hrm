<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notice extends Model
{
    protected $fillable = ['company_id', 'notice_type', 'title', 'body', 'publish_date', 'is_active'];

    protected function casts(): array
    {
        return ['publish_date' => 'date', 'is_active' => 'boolean'];
    }
}

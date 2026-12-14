<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GroupDesignation extends Model
{
    protected $fillable = ['company_id', 'name', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}

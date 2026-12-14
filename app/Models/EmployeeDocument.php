<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmployeeDocument extends Model
{
    protected $fillable = ['employee_id', 'title', 'document_type', 'file_path', 'is_verified'];

    protected function casts(): array
    {
        return ['is_verified' => 'boolean'];
    }
}

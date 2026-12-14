<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BiometricDevice extends Model
{
    protected $fillable = ['company_id', 'name', 'serial_number', 'ip_address', 'port', 'protocol', 'is_active', 'last_sync_at'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'last_sync_at' => 'datetime'];
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Machine extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'sector',
        'status',
        'serial_number',
        'last_maintenance_at',
        'next_maintenance_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'last_maintenance_at' => 'date',
            'next_maintenance_at' => 'date',
        ];
    }

    public function workOrders(): HasMany
    {
        return $this->hasMany(WorkOrder::class);
    }
}

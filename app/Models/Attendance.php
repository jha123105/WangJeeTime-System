<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_id',
        'date',
        'time_in',
        'time_out',
        'status',
        'method',
        'total_hours',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'date'     => 'date',
            'time_in'  => 'datetime',
            'time_out' => 'datetime',
        ];
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class)->withTrashed();
    }
}
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Employee extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
    'user_id',
    'full_name',
    'position',
    'contact_number',
    'date_hired',
    'qr_code',
    'pin_code',
    'photo_path',
    ];

    protected function casts(): array
    {
        return [
            'date_hired' => 'date',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    // Generate a unique QR string (e.g., WJ-2026-A8F9K2)
    public static function generateUniqueQr(): string
    {
        do {
            $code = 'WJ-' . date('Y') . '-' . strtoupper(Str::random(6));
        } while (self::withTrashed()->where('qr_code', $code)->exists());

        return $code;
    }

    // Generate a unique 4-digit PIN (e.g., 0482)
    public static function generateUniquePin(): string
    {
        do {
            $pin = str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
        } while (self::withTrashed()->where('pin_code', $pin)->exists());

        return $pin;
    }
    public function schedules()
{
    return $this->hasMany(Schedule::class);
}
public function attendances()
{
    return $this->hasMany(Attendance::class);
}
}
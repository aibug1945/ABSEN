<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Attendance extends Model
{
    use HasFactory;

    public const STATUS_ON_TIME = 'tepat_waktu';
    public const STATUS_LATE = 'terlambat';

    public const CHECKOUT_NORMAL = 'normal';
    public const CHECKOUT_EARLY = 'pulang_awal';

    protected $fillable = [
        'user_id',
        'location_id',
        'schedule_id',
        'date',
        'check_in_at',
        'check_in_lat',
        'check_in_lng',
        'check_in_distance',
        'check_in_photo',
        'check_in_status',
        'late_minutes',
        'check_out_at',
        'check_out_lat',
        'check_out_lng',
        'check_out_distance',
        'check_out_photo',
        'check_out_status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'check_in_at' => 'datetime',
            'check_out_at' => 'datetime',
            'check_in_lat' => 'float',
            'check_in_lng' => 'float',
            'check_out_lat' => 'float',
            'check_out_lng' => 'float',
            'check_in_distance' => 'integer',
            'check_out_distance' => 'integer',
            'late_minutes' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class);
    }

    public function checkInPhotoUrl(): ?string
    {
        return $this->check_in_photo ? Storage::url($this->check_in_photo) : null;
    }

    public function checkOutPhotoUrl(): ?string
    {
        return $this->check_out_photo ? Storage::url($this->check_out_photo) : null;
    }

    public function checkInStatusLabel(): string
    {
        return match ($this->check_in_status) {
            self::STATUS_ON_TIME => 'Tepat Waktu',
            self::STATUS_LATE => 'Terlambat',
            default => '-',
        };
    }

    public function checkOutStatusLabel(): string
    {
        return match ($this->check_out_status) {
            self::CHECKOUT_NORMAL => 'Normal',
            self::CHECKOUT_EARLY => 'Pulang Awal',
            default => '-',
        };
    }
}

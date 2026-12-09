<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Schedule extends Model
{
    use HasFactory;

    public const DAY_NAMES = [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
        7 => 'Minggu',
    ];

    protected $fillable = [
        'name',
        'target_category',
        'check_in_time',
        'check_out_time',
        'late_tolerance_minutes',
        'work_days',
        'is_default',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'late_tolerance_minutes' => 'integer',
            'work_days' => 'array',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function targetCategoryLabel(): string
    {
        return match ($this->target_category) {
            User::CATEGORY_POS_BAKUM => 'Pos Bakum',
            User::CATEGORY_OUTSOURCING => 'Outsourcing',
            default => 'Semua Kategori',
        };
    }

    public function workDaysLabel(): string
    {
        $days = collect($this->work_days ?? [1, 2, 3, 4, 5])
            ->map(fn ($d) => (int) $d)
            ->sort()
            ->values()
            ->all();

        if ($days === [1, 2, 3, 4, 5, 6, 7]) {
            return 'Setiap Hari';
        }
        if ($days === [1, 2, 3, 4, 5]) {
            return 'Senin–Jumat';
        }
        if ($days === [1, 2, 3, 4, 5, 6]) {
            return 'Senin–Sabtu';
        }

        return collect($days)
            ->map(fn ($d) => self::DAY_NAMES[$d] ?? '')
            ->filter()
            ->implode(', ');
    }
}

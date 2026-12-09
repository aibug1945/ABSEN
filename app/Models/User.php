<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';
    public const ROLE_USER = 'user';

    public const CATEGORY_POS_BAKUM = 'pos_bakum';
    public const CATEGORY_OUTSOURCING = 'outsourcing';

    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'category',
        'status',
        'schedule_id',
        'location_id',
        'approved_at',
        'approved_by',
        'rejection_reason',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'approved_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isRejected(): bool
    {
        return $this->status === self::STATUS_REJECTED;
    }

    public function categoryLabel(): string
    {
        return match ($this->category) {
            self::CATEGORY_POS_BAKUM => 'Pos Bakum',
            self::CATEGORY_OUTSOURCING => 'Outsourcing',
            default => $this->isAdmin() ? 'Administrator' : '-',
        };
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_APPROVED => 'Aktif',
            self::STATUS_PENDING => 'Menunggu Persetujuan',
            self::STATUS_REJECTED => 'Ditolak',
            default => '-',
        };
    }

    /**
     * Ambil jadwal efektif: jadwal khusus user -> default kategori -> default umum -> aktif pertama.
     */
    public function effectiveSchedule(): ?Schedule
    {
        if ($this->schedule && $this->schedule->is_active) {
            return $this->schedule;
        }

        if ($this->category) {
            $categoryDefault = Schedule::query()
                ->where('is_active', true)
                ->where('target_category', $this->category)
                ->orderByDesc('is_default')
                ->first();

            if ($categoryDefault) {
                return $categoryDefault;
            }
        }

        return Schedule::query()
            ->where('is_active', true)
            ->where('target_category', Location::CATEGORY_ALL)
            ->orderByDesc('is_default')
            ->first()
            ?? Schedule::query()->where('is_active', true)->first();
    }

    /**
     * Ambil daftar lokasi aktif yang diizinkan untuk user ini.
     *
     * @return Collection<int, Location>
     */
    public function effectiveLocations(): Collection
    {
        if ($this->location && $this->location->is_active) {
            return new Collection([$this->location]);
        }

        return Location::query()
            ->where('is_active', true)
            ->where(function ($query) {
                $query->where('target_category', Location::CATEGORY_ALL);
                if ($this->category) {
                    $query->orWhere('target_category', $this->category);
                }
            })
            ->orderBy('id')
            ->get();
    }
}

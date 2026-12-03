<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ArtisanProfile extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_VERIFIED = 'verified';

    public const STATUS_REJECTED = 'rejected';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'trade',
        'corridor',
        'primary_area',
        'ghana_card_number',
        'vetting_status',
        'bio',
        'starting_price_ghs',
        'max_estimate_ghs',
        'whats_included',
        'is_available',
        'momo_provider',
        'momo_number',
        'momo_account_name',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starting_price_ghs' => 'decimal:2',
            'max_estimate_ghs' => 'decimal:2',
            'whats_included' => 'array',
            'is_available' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function serviceJobs(): HasMany
    {
        return $this->hasMany(ServiceJob::class, 'artisan_id', 'user_id');
    }

    public function favoritedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'favorite_artisans')
            ->withTimestamps();
    }

    public function scopeVerified(Builder $query): Builder
    {
        return $query->where('vetting_status', self::STATUS_VERIFIED);
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('vetting_status', self::STATUS_PENDING);
    }

    public function isVerified(): bool
    {
        return $this->vetting_status === self::STATUS_VERIFIED;
    }

    public function momoProviderLabel(): string
    {
        return WorkerPayout::PROVIDERS[$this->momo_provider] ?? 'Not Configured';
    }

    /**
     * @return list<string>
     */
    public function commonFaults(): array
    {
        $trades = config('adwuma.trades', []);

        return $trades[$this->trade]['common_faults'] ?? [];
    }

    /**
     * @return array{lat: float, lng: float}
     */
    public function defaultCoordinates(): array
    {
        $areaCoords = config('adwuma.area_coordinates', []);
        if (isset($areaCoords[$this->primary_area])) {
            return $areaCoords[$this->primary_area];
        }

        $corridorMeta = config('adwuma.corridor_meta', []);
        if (isset($corridorMeta[$this->corridor])) {
            return [
                'lat' => (float) $corridorMeta[$this->corridor]['lat'],
                'lng' => (float) $corridorMeta[$this->corridor]['lng'],
            ];
        }

        $fallback = config('adwuma.default_coordinates');

        return [
            'lat' => (float) ($fallback['lat'] ?? 5.1155),
            'lng' => (float) ($fallback['lng'] ?? -1.2870),
        ];
    }
}

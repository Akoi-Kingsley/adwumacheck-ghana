<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkerPayout extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending_payout';

    public const STATUS_PAID_OUT = 'paid_out';

    public const PROVIDERS = [
        'mtn_momo' => 'MTN MoMo',
        'telecel_cash' => 'Telecel Cash',
        'at_money' => 'AT Money',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'artisan_id',
        'service_job_id',
        'momo_provider',
        'momo_number',
        'momo_account_name',
        'amount_ghs',
        'status',
        'payout_reference',
        'paid_out_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount_ghs' => 'decimal:2',
            'paid_out_at' => 'datetime',
        ];
    }

    public function artisan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'artisan_id');
    }

    public function serviceJob(): BelongsTo
    {
        return $this->belongsTo(ServiceJob::class);
    }

    public function providerLabel(): string
    {
        return self::PROVIDERS[$this->momo_provider] ?? 'Wallet Not Set';
    }
}

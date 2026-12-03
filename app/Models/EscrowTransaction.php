<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EscrowTransaction extends Model
{
    use HasFactory;

    public const TYPE_HOLD = 'hold';

    public const TYPE_RELEASE = 'release';

    public const TYPE_REFUND = 'refund';

    public const TYPE_CALLOUT_FEE = 'callout_fee';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'service_job_id',
        'type',
        'amount_ghs',
        'promo_code',
        'fee_discount_ghs',
        'gateway_reference',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount_ghs' => 'decimal:2',
            'fee_discount_ghs' => 'decimal:2',
        ];
    }

    public function serviceJob(): BelongsTo
    {
        return $this->belongsTo(ServiceJob::class);
    }
}

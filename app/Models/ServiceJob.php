<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ServiceJob extends Model
{
    use HasFactory;

    public const STATUS_QUOTE_REQUESTED = 'quote_requested';

    public const STATUS_QUOTE_SENT = 'quote_sent';

    public const STATUS_FUNDED = 'funded';

    public const STATUS_IN_TRANSIT = 'in_transit';

    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_DISPUTED = 'disputed';

    /**
     * Simple customer-friendly arrival time windows.
     *
     * @var list<string>
     */
    public const PREFERRED_WINDOWS = [
        'As Soon As Possible',
        'Morning (8 AM – 12 PM)',
        'Afternoon (12 PM – 4 PM)',
        'Evening (4 PM – 7 PM)',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'job_reference',
        'customer_id',
        'artisan_id',
        'trade',
        'area',
        'is_third_party_booking',
        'onsite_contact_name',
        'onsite_contact_phone',
        'ghanapost_gps',
        'latitude',
        'longitude',
        'problem_description',
        'quoted_amount_ghs',
        'platform_fee_ghs',
        'promo_code',
        'fee_discount_ghs',
        'status',
        'arrival_pin',
        'arrival_verified_at',
        'handover_otp',
        'before_photo_path',
        'after_photo_path',
        'voice_note_path',
        'scheduled_for',
        'preferred_window',
        'completed_at',
        'rating',
        'review_comment',
        'reviewed_at',
        'warranty_expires_at',
        'warranty_claimed_at',
        'warranty_claim_reason',
        'disputed_at',
        'dispute_reason',
        'cancelled_at',
        'cancellation_reason',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_third_party_booking' => 'boolean',
            'latitude' => 'float',
            'longitude' => 'float',
            'quoted_amount_ghs' => 'decimal:2',
            'platform_fee_ghs' => 'decimal:2',
            'fee_discount_ghs' => 'decimal:2',
            'arrival_verified_at' => 'datetime',
            'scheduled_for' => 'datetime',
            'completed_at' => 'datetime',
            'rating' => 'integer',
            'reviewed_at' => 'datetime',
            'warranty_expires_at' => 'datetime',
            'warranty_claimed_at' => 'datetime',
            'disputed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function artisan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'artisan_id');
    }

    public function escrowTransactions(): HasMany
    {
        return $this->hasMany(EscrowTransaction::class);
    }

    public function changeOrders(): HasMany
    {
        return $this->hasMany(JobChangeOrder::class);
    }

    public function workerPayout(): HasOne
    {
        return $this->hasOne(WorkerPayout::class);
    }

    public function hasRequiredProofPhotos(): bool
    {
        return ! empty($this->before_photo_path) && ! empty($this->after_photo_path);
    }

    public function approvedChangeOrdersTotalGhs(): string
    {
        $total = $this->relationLoaded('changeOrders')
            ? $this->changeOrders->where('status', JobChangeOrder::STATUS_APPROVED)->sum(fn (JobChangeOrder $co) => (float) $co->amount_ghs)
            : (float) $this->changeOrders()->where('status', JobChangeOrder::STATUS_APPROVED)->sum('amount_ghs');

        return number_format(round((float) $total, 2), 2, '.', '');
    }

    /**
     * Customer payable base deposit after any promo fee waiver discount.
     */
    public function customerBaseDepositGhs(): string
    {
        $deposit = round(((float) $this->quoted_amount_ghs) - ((float) $this->fee_discount_ghs), 2);

        return number_format(max(0, $deposit), 2, '.', '');
    }

    /**
     * Net workmanship payout + approved parts change orders released upon handover completion.
     * Note: ADWUMAFREE waives AdwumaCheck's platform fee while keeping the artisan's base payout untouched.
     */
    public function netWorkmanshipGhs(): string
    {
        $baseNet = round(((float) $this->quoted_amount_ghs) - ((float) $this->platform_fee_ghs), 2);
        $approvedParts = (float) $this->approvedChangeOrdersTotalGhs();

        return number_format(max(0, round($baseNet + $approvedParts, 2)), 2, '.', '');
    }

    public function totalLockedEscrowGhs(): string
    {
        $total = round(((float) $this->customerBaseDepositGhs()) + ((float) $this->approvedChangeOrdersTotalGhs()), 2);

        return number_format(max(0, $total), 2, '.', '');
    }

    public function isWarrantyActive(): bool
    {
        return $this->status === self::STATUS_COMPLETED
            && $this->warranty_expires_at !== null
            && $this->warranty_expires_at->isFuture();
    }

    public function isDisputeSlaBreached(): bool
    {
        if ($this->status !== self::STATUS_DISPUTED) {
            return false;
        }

        $slaHours = (int) config('adwuma.dispute_sla_hours', 24);
        $disputedAt = $this->disputed_at ?? $this->updated_at;

        return $disputedAt !== null && $disputedAt->lte(now()->subHours($slaHours));
    }

    public function isQuotePhase(): bool
    {
        return in_array($this->status, [self::STATUS_QUOTE_REQUESTED, self::STATUS_QUOTE_SENT], true);
    }

    public function isFundedOrActive(): bool
    {
        return in_array($this->status, [self::STATUS_FUNDED, self::STATUS_IN_TRANSIT, self::STATUS_IN_PROGRESS], true);
    }

    /**
     * Visual 4-step milestone number (1 to 4).
     */
    public function progressStep(): int
    {
        return match ($this->status) {
            self::STATUS_QUOTE_REQUESTED, self::STATUS_QUOTE_SENT => 0,
            self::STATUS_FUNDED => 1,
            self::STATUS_IN_TRANSIT => 2,
            self::STATUS_IN_PROGRESS => 3,
            self::STATUS_COMPLETED => 4,
            default => 1,
        };
    }

    public function nextStepGuidance(): string
    {
        return match ($this->status) {
            self::STATUS_QUOTE_REQUESTED => "Waiting for {$this->artisan->name} to review your job and send a custom GHS price. No money is locked yet.",
            self::STATUS_QUOTE_SENT => "{$this->artisan->name} sent a custom price of GHS ".number_format((float) $this->quoted_amount_ghs, 2).". Review and lock it into Safe Payment Hold to confirm your booking.",
            self::STATUS_FUNDED => $this->is_third_party_booking
                ? "Your payment is held safely; {$this->onsite_contact_name} has the 4-digit gate code to let {$this->artisan->name} in."
                : "Your money is held safely—give {$this->artisan->name} your 4-digit gate code when they arrive.",
            self::STATUS_IN_TRANSIT => "Your artisan is on the way to {$this->area}; show your 4-digit gate code at the door to start.",
            self::STATUS_IN_PROGRESS => 'Share your 4-digit finish code with your artisan only after you inspect and approve the finished work.',
            self::STATUS_COMPLETED => $this->isWarrantyActive()
                ? 'Job done and paid; your 7-day workmanship warranty runs until '.$this->warranty_expires_at->format('d M Y').'.'
                : 'Job completed and payment sent to the artisan.',
            self::STATUS_CANCELLED => 'This booking was cancelled and your refund was processed.',
            self::STATUS_DISPUTED => 'Our support team is checking your photos within our 24-hour support check.',
            default => 'Follow your job progress here.',
        };
    }

    public function whatsappShareUrl(): string
    {
        $artisanName = $this->artisan?->name ?? 'ID Checked Artisan';
        $artisanPhone = $this->artisan?->phone ?? '';
        $ghanaCard = $this->artisan?->artisanProfile?->ghana_card_number ?? 'ID Checked';
        $maskedCard = strlen($ghanaCard) > 7 ? substr($ghanaCard, 0, 7).'****'.substr($ghanaCard, -2) : $ghanaCard;

        $text = "AdwumaCheck Ghana Safety Share:\n"
            ."Job: {$this->job_reference} ({$this->trade})\n"
            ."ID Checked Artisan: {$artisanName} ({$artisanPhone})\n"
            ."Ghana Card ID: {$maskedCard}\n"
            ."Area: {$this->area} (GPS: {$this->ghanapost_gps})";

        return 'https://wa.me/?text='.rawurlencode($text);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_QUOTE_REQUESTED => 'Custom Price Requested',
            self::STATUS_QUOTE_SENT => 'Custom Price Ready',
            self::STATUS_FUNDED => 'Safe Payment Hold',
            self::STATUS_IN_TRANSIT => 'Artisan On The Way',
            self::STATUS_IN_PROGRESS => 'Work in Progress',
            self::STATUS_COMPLETED => 'Done & Paid',
            self::STATUS_CANCELLED => 'Cancelled',
            self::STATUS_DISPUTED => '24-Hour Support Check',
            default => ucfirst(str_replace('_', ' ', $this->status)),
        };
    }
}

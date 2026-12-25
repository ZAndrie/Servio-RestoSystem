<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_PREPARING = 'preparing';

    public const STATUS_READY = 'ready';

    public const STATUS_SERVED = 'served';

    public const STATUS_PAID = 'paid';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_PREPARING,
        self::STATUS_READY,
        self::STATUS_SERVED,
        self::STATUS_PAID,
        self::STATUS_CANCELLED,
    ];

    public const ACTIVE_STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_PREPARING,
        self::STATUS_READY,
        self::STATUS_SERVED,
    ];

    public const PAYMENT_UNPAID = 'unpaid';

    public const PAYMENT_PAID = 'paid';

    public const PAYMENT_STATUSES = [
        self::PAYMENT_UNPAID,
        self::PAYMENT_PAID,
    ];

    public const PAYMENT_CASH = 'cash';

    public const PAYMENT_GCASH = 'gcash';

    public const PAYMENT_CARD = 'card';

    public const PAYMENT_METHODS = [
        self::PAYMENT_CASH,
        self::PAYMENT_GCASH,
        self::PAYMENT_CARD,
    ];

    public const TYPE_DINE_IN = 'dine_in';

    public const TYPE_TAKEOUT = 'takeout';

    public const ORDER_TYPES = [
        self::TYPE_DINE_IN,
        self::TYPE_TAKEOUT,
    ];

    public const DISCOUNT_NONE = 'none';

    public const DISCOUNT_SENIOR = 'senior';

    public const DISCOUNT_PWD = 'pwd';

    public const DISCOUNT_PROMO = 'promo';

    public const DISCOUNT_TYPES = [
        self::DISCOUNT_NONE,
        self::DISCOUNT_SENIOR,
        self::DISCOUNT_PWD,
        self::DISCOUNT_PROMO,
    ];

    public const VAT_RATE = 0.12;

    public const STATUTORY_DISCOUNT_RATE = 0.20;

    /**
     * Strict forward-only kitchen/dining status transition map (for paid orders).
     *
     * @var array<string, string>
     */
    public const NEXT_STATUS = [
        self::STATUS_PENDING => self::STATUS_PREPARING,
        self::STATUS_PREPARING => self::STATUS_READY,
        self::STATUS_READY => self::STATUS_SERVED,
        self::STATUS_SERVED => self::STATUS_PAID,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'branch_id',
        'order_ref',
        'order_type',
        'table_id',
        'customer_name',
        'user_id',
        'status',
        'payment_status',
        'subtotal',
        'discount_type',
        'discount_amount',
        'vat_amount',
        'service_charge',
        'total',
        'payment_method',
        'amount_paid',
        'change_amount',
        'cancellation_reason',
        'cancelled_by',
        'cancelled_at',
        'paid_at',
    ];

    /**
     * @var list<string>
     */
    protected $appends = [
        'table_number',
        'server_name',
        'change_amount',
        'change',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'branch_id' => 'integer',
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'vat_amount' => 'decimal:2',
            'service_charge' => 'decimal:2',
            'total' => 'decimal:2',
            'amount_paid' => 'decimal:2',
            'change_amount' => 'decimal:2',
            'cancelled_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $order): void {
            if ($order->branch_id === null) {
                if ($order->table_id !== null) {
                    $tableBranchId = Table::query()->whereKey($order->table_id)->value('branch_id');
                    $order->branch_id = $tableBranchId ? (int) $tableBranchId : Branch::defaultBranch()->id;
                } else {
                    $order->branch_id = Branch::defaultBranch()->id;
                }
            }
        });
    }

    public function getOrderRefAttribute(?string $value): string
    {
        return $value ?: ('ORD-'.(1000 + (int) $this->id));
    }

    public function getTableNumberAttribute(): ?string
    {
        if ($this->table_id === null) {
            return $this->order_type === self::TYPE_TAKEOUT ? 'Takeout' : null;
        }

        if ($this->relationLoaded('table')) {
            /** @var Table|null $diningTable */
            $diningTable = $this->getRelation('table');

            return $diningTable?->table_number;
        }

        return $this->table()->value('table_number');
    }

    public function getServerNameAttribute(): ?string
    {
        if ($this->relationLoaded('user')) {
            /** @var User|null $server */
            $server = $this->getRelation('user');

            return $server?->name;
        }

        return $this->user()->value('name');
    }

    public function getChangeAmountAttribute(?string $value = null): ?string
    {
        if ($value !== null) {
            return number_format((float) $value, 2, '.', '');
        }

        if ($this->amount_paid === null) {
            return null;
        }

        $paidCents = (int) round(((float) $this->amount_paid) * 100);
        $totalCents = (int) round(((float) $this->total) * 100);

        return number_format(max(0, $paidCents - $totalCents) / 100, 2, '.', '');
    }

    public function getChangeAttribute(): ?string
    {
        return $this->change_amount;
    }

    public function canTransitionTo(string $targetStatus): bool
    {
        return (self::NEXT_STATUS[$this->status] ?? null) === $targetStatus;
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function table(): BelongsTo
    {
        return $this->belongsTo(Table::class, 'table_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'order_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'order_id')->orderBy('paid_at')->orderBy('id');
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(OrderStatusLog::class, 'order_id')->orderBy('changed_at')->orderBy('id');
    }

    public function recordStatusLog(
        ?string $fromStatus,
        string $toStatus,
        ?int $changedBy = null,
        ?string $notes = null,
        ?\DateTimeInterface $changedAt = null,
    ): OrderStatusLog {
        /** @var OrderStatusLog $log */
        $log = $this->statusLogs()->create([
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'changed_by' => $changedBy,
            'notes' => $notes,
            'changed_at' => $changedAt ?? now(),
        ]);

        return $log;
    }
}

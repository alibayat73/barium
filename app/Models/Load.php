<?php

namespace App\Models;

use App\Enums\LoadStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Load extends Model
{
    protected $fillable = [
        'sender_id',
        'driver_id',
        'total_amount',
        'status',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => LoadStatus::class,
            'completed_at' => 'datetime',
        ];
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /**
     * @return array{driver_amount:int, platform_fee_amount:int, tax_amount:int}
     */
    public function getSettlementBreakdown(): array
    {
        $driverAmount = intdiv($this->total_amount * 90, 100);
        $platformFeeAmount = intdiv($this->total_amount * 4, 100);
        $taxAmount = $this->total_amount - $driverAmount - $platformFeeAmount;

        return [
            'driver_amount' => $driverAmount,
            'platform_fee_amount' => $platformFeeAmount,
            'tax_amount' => $taxAmount,
        ];
    }
}

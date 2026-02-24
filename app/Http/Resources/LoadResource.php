<?php

namespace App\Http\Resources;

use App\Models\Load;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Load
 */
class LoadResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'sender' => $this->sender,
            'driver' => $this->driver,
            'total_amount' => $this->total_amount,
            'status' => $this->status->value,
            'completed_at' => $this->completed_at,
            'settlement' => $this->getSettlementBreakdown(),
        ];
    }
}

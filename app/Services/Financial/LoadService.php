<?php

namespace App\Services\Financial;

use App\Enums\LoadStatus;
use App\Events\LoadRequested;
use App\Events\LoadShipped;
use App\Models\Load;

readonly class LoadService
{
    public function createLoadAndFund(int $driverId, int $totalAmount): Load
    {
        $load = Load::query()->create([
            'sender_id' => auth()->id(),
            'driver_id' => $driverId,
            'total_amount' => $totalAmount,
            'status' => LoadStatus::Pending,
        ]);
        event(new LoadRequested($load));

        return $load;
    }

    public function completeLoadAndSettle(Load $load): Load
    {
        $load->update([
            'status' => LoadStatus::Shipped,
            'completed_at' => now(),
        ]);
        event(new LoadShipped($load));

        return $load;
    }
}

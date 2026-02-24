<?php

namespace App\Services\Financial;

use App\Enums\LoadStatus;
use App\Enums\UserRole;
use App\Events\LoadRequested;
use App\Events\LoadShipped;
use App\Models\Load;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

readonly class LoadService
{
    public function __construct(private BalanceService $balanceService) {}

    public function createLoadAndFund(int $senderId, int $driverId, int $totalAmount): Load
    {
        return DB::transaction(function () use ($senderId, $driverId, $totalAmount): Load {

            $users = User::query()
                ->whereIn('id', [$senderId, $driverId])
                ->orWhere('role', '=', UserRole::Platform->value)
                ->lockForUpdate()
                ->get();

            $sender = $users->where('id', '=', $senderId)->firstOrFail();
            $driver = $users->where('id', '=', $driverId)->firstOrFail();

            $load = Load::query()->create([
                'sender_id' => $sender->id,
                'driver_id' => $driver->id,
                'total_amount' => $totalAmount,
                'status' => LoadStatus::Pending,
            ]);

            event(new LoadRequested($load));

            return $load;
        });
    }

    public function completeLoadAndSettle(Load $load): Load
    {
        return DB::transaction(function () use ($load): Load {

            $lockedLoad = Load::query()
                ->with(['driver'])
                ->whereKey($load->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->isLoadNotShippedYet($lockedLoad);
            $this->areSystemUsersPresent();
            $this->platformHasSufficientBalance($lockedLoad);

            $lockedLoad->update([
                'status' => LoadStatus::Shipped,
                'completed_at' => now(),
            ]);

            event(new LoadShipped($lockedLoad));

            return $lockedLoad;
        });
    }

    private function isLoadNotShippedYet(Load $load): void
    {
        if ($load->status === LoadStatus::Shipped) {
            throw new ConflictHttpException('Load has already been completed.');
        }
    }

    private function areSystemUsersPresent(): void
    {
        if (! app()->get('platform') instanceof User || ! app()->get('tax') instanceof User) {
            throw ValidationException::withMessages([
                'load_id' => ['Platform or tax system account is missing.'],
            ]);
        }
    }

    private function platformHasSufficientBalance(Load $load): void
    {
        $settlement = $load->getSettlementBreakdown();
        $platformDebitTotal = $settlement['driver_amount'] + $settlement['tax_amount'];
        $platformBalance = $this->balanceService->getBalances([app()->get('platform')->id]);
        if ($platformBalance < $platformDebitTotal) {
            throw ValidationException::withMessages([
                'load_id' => ['Platform account has insufficient balance for settlement.'],
            ]);
        }
    }
}

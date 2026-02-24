<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CompleteLoadRequest;
use App\Http\Requests\StoreLoadRequest;
use App\Http\Resources\LoadResource;
use App\Models\Load;
use App\Services\Financial\BalanceService;
use App\Services\Financial\LoadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class LoadController extends Controller
{
    public function __construct(
        private readonly LoadService $loadService,
        private readonly BalanceService $balanceService
    ) {}

    public function store(StoreLoadRequest $request): JsonResponse
    {
        try {
            DB::beginTransaction();
            $load = $this->loadService->createLoadAndFund(
                $request->integer('driver_id'),
                $request->integer('total_amount'),
            );

            $balances = $this->balanceService->getBalances([
                $load->sender_id,
                $load->driver_id,
            ]);
            DB::commit();
        } catch (\Throwable $exception) {
            DB::rollBack();
            throw $exception;
        }

        return LoadResource::make($load)
            ->additional([
                'meta' => [
                    'sender_balance' => $balances[$load->sender_id] ?? 0,
                    'driver_balance' => $balances[$load->driver_id] ?? 0,
                ],
            ])
            ->response()
            ->setStatusCode(201);
    }

    public function show(Load $load): LoadResource
    {
        $load->loadMissing(['sender', 'driver']);

        return LoadResource::make($load);
    }

    public function complete(CompleteLoadRequest $request, Load $load): LoadResource
    {
        $completedLoad = DB::transaction(fn(): Load => $this->loadService->completeLoadAndSettle($load));

        return LoadResource::make($completedLoad);
    }
}

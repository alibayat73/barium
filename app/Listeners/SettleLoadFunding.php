<?php

namespace App\Listeners;

use App\Enums\TransactionDirection;
use App\Enums\TransactionType;
use App\Events\LoadShipped;

class SettleLoadFunding
{
    public function handle(LoadShipped $event): void
    {
        $event->load->transactions()->createMany([
            [
                'user_id' => app()->get('platform')->id,
                'counterparty_user_id' => $event->load->driver_id,
                'direction' => TransactionDirection::Debit,
                'amount' => $event->load->getSettlementBreakdown()['driver_amount'],
                'type' => TransactionType::DriverPayout,
                'reference' => "LOAD-{$event->load->id}-DRIVER-PAYOUT-PLATFORM-DEBIT",
            ],
            [
                'user_id' => $event->load->driver_id,
                'counterparty_user_id' => app()->get('platform')->id,
                'direction' => TransactionDirection::Credit,
                'amount' => $event->load->getSettlementBreakdown()['driver_amount'],
                'type' => TransactionType::DriverPayout,
                'reference' => "LOAD-{$event->load->id}-DRIVER-PAYOUT-DRIVER-CREDIT",
            ],
            [
                'user_id' => app()->get('platform')->id,
                'counterparty_user_id' => app()->get('tax')->id,
                'direction' => TransactionDirection::Debit,
                'amount' => $event->load->getSettlementBreakdown()['tax_amount'],
                'type' => TransactionType::TaxAllocation,
                'reference' => "LOAD-{$event->load->id}-TAX-ALLOCATION-PLATFORM-DEBIT",
            ],
            [
                'user_id' => app()->get('tax')->id,
                'counterparty_user_id' => app()->get('platform')->id,
                'direction' => TransactionDirection::Credit,
                'amount' => $event->load->getSettlementBreakdown()['tax_amount'],
                'type' => TransactionType::TaxAllocation,
                'reference' => "LOAD-{$event->load->id}-TAX-ALLOCATION-TAX-CREDIT",
            ],
        ]);
    }
}

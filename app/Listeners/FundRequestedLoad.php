<?php

namespace App\Listeners;

use App\Enums\TransactionDirection;
use App\Enums\TransactionType;
use App\Events\LoadRequested;

class FundRequestedLoad
{
    public function handle(LoadRequested $event): void
    {
        $event->load->transactions()->createMany([
            [
                'user_id' => $event->load->sender_id,
                'counterparty_user_id' => app()->get('platform')->id,
                'direction' => TransactionDirection::Debit,
                'amount' => $event->load->total_amount,
                'type' => TransactionType::LoadFunding,
                'reference' => "LOAD-{$event->load->id}-FUNDING-SENDER-DEBIT",
            ],
            [
                'user_id' => app()->get('platform')->id,
                'counterparty_user_id' => $event->load->sender_id,
                'direction' => TransactionDirection::Credit,
                'amount' => $event->load->total_amount,
                'type' => TransactionType::LoadFunding,
                'reference' => "LOAD-{$event->load->id}-FUNDING-PLATFORM-CREDIT",
            ]
        ]);
    }
}

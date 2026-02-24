<?php

namespace Database\Seeders;

use App\Enums\TransactionDirection;
use App\Enums\TransactionType;
use App\Models\Transaction;
use Illuminate\Database\Seeder;

class SenderInitialFundingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Transaction::query()->firstOrCreate([
            'reference' => 'SEED-SENDER-INITIAL-FUNDING',
        ], [
            'user_id' => 1 /* Sender */,
            'counterparty_user_id' => null,
            'load_id' => null,
            'direction' => TransactionDirection::Credit,
            'amount' => 10_000_000,
            'type' => TransactionType::InitialFunding,
            'reference' => 'SEED-SENDER-INITIAL-FUNDING',
        ]);
    }
}

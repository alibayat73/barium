<?php

namespace App\Services\Financial;

use App\Enums\TransactionDirection;
use App\Models\Transaction;

class BalanceService
{
    public function getBalance(int $userId): int
    {
        $balances = $this->getBalances([$userId]);
        return $balances[$userId] ?? 0;
    }

    /**
     * Get balances for the users provided.
     *
     * @param array<int, int> $userIds
     * @return array<int, int>
     */
    public function getBalances(array $userIds): array
    {
        if ($userIds === []) {
            return [];
        }

        $rows = Transaction::query()
            ->selectRaw(
                'user_id, COALESCE(SUM(CASE WHEN direction = ? THEN amount ELSE -amount END), 0) as balance',
                [TransactionDirection::Credit->value],
            )
            ->whereIn('user_id', $userIds)
            ->groupBy('user_id')
            ->get();

        $balances = $rows
            ->mapWithKeys(fn(Transaction $row): array => [$row->user_id => $row->getAttribute('balance')])
            ->all();

        foreach ($userIds as $userId) {
            if (!array_key_exists($userId, $balances)) {
                $balances[$userId] = 0;
            }
        }

        return $balances;
    }
}

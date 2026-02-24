<?php

namespace Tests\Feature\Financial;

use App\Enums\LoadStatus;
use App\Enums\TransactionDirection;
use App\Enums\TransactionType;
use App\Enums\UserRole;
use App\Models\Load;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LoadLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private User $sender;

    private User $driver;

    private User $platform;

    private User $tax;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();

        $this->sender = User::query()->where('role', UserRole::Sender->value)->firstOrFail();
        $this->driver = User::query()->where('role', UserRole::Driver->value)->firstOrFail();
        $this->platform = User::query()->where('role', UserRole::Platform->value)->firstOrFail();
        $this->tax = User::query()->where('role', UserRole::Tax->value)->firstOrFail();
    }

    public function test_create_load_creates_pending_load_and_funding_transactions(): void
    {
        Sanctum::actingAs($this->sender);

        $response = $this->postJson('/api/loads', [
            'driver_id' => $this->driver->id,
            'total_amount' => 120_000,
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.status', LoadStatus::Pending->value)
            ->assertJsonPath('data.sender.id', $this->sender->id)
            ->assertJsonPath('data.driver.id', $this->driver->id);

        $loadId = (int) $response->json('data.id');

        $this->assertDatabaseHas('transactions', [
            'load_id' => $loadId,
            'user_id' => $this->sender->id,
            'counterparty_user_id' => $this->platform->id,
            'direction' => TransactionDirection::Debit->value,
            'type' => TransactionType::LoadFunding->value,
            'amount' => 120_000,
        ]);

        $this->assertDatabaseHas('transactions', [
            'load_id' => $loadId,
            'user_id' => $this->platform->id,
            'counterparty_user_id' => $this->sender->id,
            'direction' => TransactionDirection::Credit->value,
            'type' => TransactionType::LoadFunding->value,
            'amount' => 120_000,
        ]);
    }

    public function test_create_load_fails_on_insufficient_sender_balance(): void
    {
        Sanctum::actingAs($this->sender);

        $response = $this->postJson('/api/loads', [
            'driver_id' => $this->driver->id,
            'total_amount' => 99_000_000,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['total_amount']);
    }

    public function test_create_load_fails_if_driver_role_is_invalid(): void
    {
        Sanctum::actingAs($this->sender);

        $response = $this->postJson('/api/loads', [
            'driver_id' => $this->platform->id,
            'total_amount' => 100_000,
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors(['driver_id']);
    }

    public function test_complete_load_updates_status_and_creates_settlement_transactions(): void
    {
        $load = $this->createPendingLoad(123_457);
        $settlement = $load->getSettlementBreakdown();

        Sanctum::actingAs($this->driver);
        $response = $this->postJson("/api/loads/{$load->id}/complete");

        $response->assertOk()
            ->assertJsonPath('data.status', LoadStatus::Shipped->value)
            ->assertJsonPath('data.settlement.driver_amount', $settlement['driver_amount'])
            ->assertJsonPath('data.settlement.tax_amount', $settlement['tax_amount']);

        $this->assertDatabaseHas('loads', [
            'id' => $load->id,
            'status' => LoadStatus::Shipped->value,
        ]);

        $this->assertDatabaseHas('transactions', [
            'load_id' => $load->id,
            'user_id' => $this->platform->id,
            'counterparty_user_id' => $this->driver->id,
            'direction' => TransactionDirection::Debit->value,
            'type' => TransactionType::DriverPayout->value,
            'amount' => $settlement['driver_amount'],
        ]);

        $this->assertDatabaseHas('transactions', [
            'load_id' => $load->id,
            'user_id' => $this->driver->id,
            'counterparty_user_id' => $this->platform->id,
            'direction' => TransactionDirection::Credit->value,
            'type' => TransactionType::DriverPayout->value,
            'amount' => $settlement['driver_amount'],
        ]);

        $this->assertDatabaseHas('transactions', [
            'load_id' => $load->id,
            'user_id' => $this->platform->id,
            'counterparty_user_id' => $this->tax->id,
            'direction' => TransactionDirection::Debit->value,
            'type' => TransactionType::TaxAllocation->value,
            'amount' => $settlement['tax_amount'],
        ]);

        $this->assertDatabaseHas('transactions', [
            'load_id' => $load->id,
            'user_id' => $this->tax->id,
            'counterparty_user_id' => $this->platform->id,
            'direction' => TransactionDirection::Credit->value,
            'type' => TransactionType::TaxAllocation->value,
            'amount' => $settlement['tax_amount'],
        ]);
    }

    public function test_complete_load_fails_with_403_when_already_shipped(): void
    {
        $load = $this->createPendingLoad(100_000);

        Sanctum::actingAs($this->driver);
        $this->postJson("/api/loads/{$load->id}/complete")->assertOk();
        $this->postJson("/api/loads/{$load->id}/complete")->assertForbidden();
    }

    private function createPendingLoad(int $totalAmount): Load
    {
        Sanctum::actingAs($this->sender);
        $response = $this->postJson('/api/loads', [
            'driver_id' => $this->driver->id,
            'total_amount' => $totalAmount,
        ]);

        $response->assertCreated();

        return Load::query()->findOrFail($response->json('data.id'));
    }
}
